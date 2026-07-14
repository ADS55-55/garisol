<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\NoteStatus;
use App\Enums\NoteType;
use App\Enums\PaymentMode;
use App\Enums\PaymentReceiptStatus;
use App\Enums\UserType;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PaymentAllocation;
use App\Models\PaymentReceipt;
use App\Models\User;
use App\Notifications\ChequeBouncedNotification;
use App\Notifications\PaymentReceivedNotification;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentService
{
    public function __construct(
        private readonly NumberSeriesService $numbers,
        private readonly AuditService $audit,
    ) {}

    /**
     * @param  array{
     *   customer_id:int,
     *   receipt_date?:string,
     *   amount:float|string,
     *   mode:string,
     *   reference_no?:?string,
     *   bank_name?:?string,
     *   cheque_date?:?string,
     *   remarks?:?string,
     *   allocations: list<array{invoice_id:?int,amount:float|string}>
     * }  $data
     */
    public function record(array $data, User $by): PaymentReceipt
    {
        return DB::transaction(function () use ($data, $by) {
            $customer = Customer::query()->lockForUpdate()->findOrFail($data['customer_id']);
            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw new InvalidArgumentException('Receipt amount must be positive.');
            }

            $mode = PaymentMode::from($data['mode']);
            $allocations = $data['allocations'] ?? [];
            $allocSum = round(collect($allocations)->sum(fn ($a) => (float) $a['amount']), 2);

            if ($allocSum - $amount > 0.0001) {
                throw new InvalidArgumentException('Allocations exceed receipt amount.');
            }

            // Remainder on account
            $remainder = round($amount - $allocSum, 2);
            if ($remainder > 0.0001) {
                $allocations[] = ['invoice_id' => null, 'amount' => $remainder];
            }

            if ($allocations === []) {
                $allocations[] = ['invoice_id' => null, 'amount' => $amount];
            }

            $isPdc = $mode === PaymentMode::PDC;
            if ($isPdc && blank($data['cheque_date'] ?? null)) {
                throw new InvalidArgumentException('PDC requires a cheque date.');
            }

            $status = $isPdc ? PaymentReceiptStatus::PENDING_PDC : PaymentReceiptStatus::CLEARED;

            $receipt = PaymentReceipt::create([
                'receipt_number' => $this->numbers->next('RECEIPT'),
                'customer_id' => $customer->id,
                'receipt_date' => $data['receipt_date'] ?? now()->toDateString(),
                'amount' => $amount,
                'mode' => $mode,
                'reference_no' => $data['reference_no'] ?? null,
                'bank_name' => $data['bank_name'] ?? null,
                'cheque_date' => $data['cheque_date'] ?? null,
                'status' => $status,
                'recorded_by_id' => $by->id,
                'remarks' => $data['remarks'] ?? null,
            ]);

            $touchedInvoiceIds = [];
            foreach ($allocations as $row) {
                $lineAmount = round((float) $row['amount'], 2);
                if ($lineAmount <= 0) {
                    continue;
                }
                $invoiceId = $row['invoice_id'] ?? null;
                if ($invoiceId) {
                    $invoice = Invoice::query()
                        ->whereKey($invoiceId)
                        ->where('customer_id', $customer->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($status === PaymentReceiptStatus::CLEARED) {
                        $balance = $this->invoiceOpenBalance($invoice);
                        if ($lineAmount > $balance + 0.0001) {
                            throw new InvalidArgumentException(
                                "Allocation for {$invoice->invoice_number} exceeds balance {$balance}."
                            );
                        }
                    }
                    $touchedInvoiceIds[] = $invoice->id;
                }

                PaymentAllocation::create([
                    'receipt_id' => $receipt->id,
                    'invoice_id' => $invoiceId,
                    'amount' => $lineAmount,
                ]);
            }

            if ($status === PaymentReceiptStatus::CLEARED) {
                foreach (array_unique($touchedInvoiceIds) as $id) {
                    $this->recomputeInvoiceStatus(Invoice::findOrFail($id));
                }
                $this->notifyOwnerOfReceipt($receipt->fresh(['customer', 'allocations.invoice']), $customer);
            }

            $this->audit->logModel('payment.recorded', $receipt, null, $this->audit->snapshot($receipt));

            return $receipt->fresh(['allocations.invoice', 'customer', 'recordedBy']);
        });
    }

    public function clearPdc(PaymentReceipt $receipt, User $by): PaymentReceipt
    {
        return DB::transaction(function () use ($receipt, $by) {
            $receipt = PaymentReceipt::query()->whereKey($receipt->id)->lockForUpdate()->firstOrFail();

            if ($receipt->status !== PaymentReceiptStatus::PENDING_PDC) {
                throw new InvalidArgumentException('Only PENDING_PDC receipts can be cleared.');
            }

            $before = $this->audit->snapshot($receipt);
            $receipt->update(['status' => PaymentReceiptStatus::CLEARED]);
            $receipt->load(['allocations.invoice', 'customer']);

            foreach ($receipt->allocations->whereNotNull('invoice_id') as $alloc) {
                $this->recomputeInvoiceStatus($alloc->invoice->fresh());
            }

            $this->notifyOwnerOfReceipt($receipt, $receipt->customer);
            $this->audit->logModel('payment.pdc_cleared', $receipt, $before);

            return $receipt->fresh(['allocations.invoice', 'customer']);
        });
    }

    public function bouncePdc(PaymentReceipt $receipt, User $by, ?string $note = null): PaymentReceipt
    {
        return DB::transaction(function () use ($receipt, $by, $note) {
            $receipt = PaymentReceipt::query()->whereKey($receipt->id)->lockForUpdate()->firstOrFail();

            if (! in_array($receipt->status, [PaymentReceiptStatus::PENDING_PDC, PaymentReceiptStatus::CLEARED], true)) {
                throw new InvalidArgumentException('Only PDC/cleared cheque receipts can bounce.');
            }

            $wasCleared = $receipt->status === PaymentReceiptStatus::CLEARED;
            $before = $this->audit->snapshot($receipt);
            $receipt->load(['allocations.invoice', 'customer.owner']);

            $invoiceIds = $receipt->allocations->pluck('invoice_id')->filter()->unique()->all();

            foreach ($receipt->allocations as $alloc) {
                $alloc->delete();
            }

            $receipt->update([
                'status' => PaymentReceiptStatus::BOUNCED,
                'remarks' => trim(($receipt->remarks ? $receipt->remarks."\n" : '').'BOUNCED'.($note ? ": {$note}" : '')),
            ]);

            if ($wasCleared) {
                foreach ($invoiceIds as $id) {
                    $this->recomputeInvoiceStatus(Invoice::findOrFail($id));
                }
            }

            $customer = $receipt->customer;
            $customer->increment('bounced_count');

            $message = sprintf(
                'Cheque/PDC %s bounced for %s (%s). Invoice balances restored.',
                $receipt->receipt_number,
                $customer->name,
                format_inr($receipt->amount),
            );

            $notification = new ChequeBouncedNotification('Cheque bounced', $message, $receipt->fresh());
            $customer->owner?->notify($notification);
            User::query()
                ->where('user_type', UserType::SALES_HEAD)
                ->where('is_active', true)
                ->get()
                ->each(fn (User $u) => $u->notify($notification));

            $this->audit->logModel('payment.bounced', $receipt, $before);

            return $receipt->fresh(['customer']);
        });
    }

    /**
     * Oldest-first auto allocation suggestion for open invoices.
     *
     * @return list<array{invoice_id:int,amount:float,invoice_number:string,balance:float}>
     */
    public function suggestOldestFirst(Customer $customer, float $amount): array
    {
        $amount = round($amount, 2);
        $out = [];
        $remaining = $amount;

        $invoices = Invoice::query()
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', [InvoiceStatus::PAID, InvoiceStatus::CANCELLED])
            ->orderBy('due_date')
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();

        foreach ($invoices as $invoice) {
            if ($remaining <= 0.0001) {
                break;
            }
            $balance = $this->invoiceOpenBalance($invoice);
            if ($balance <= 0.0001) {
                continue;
            }
            $take = min($balance, $remaining);
            $out[] = [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'balance' => $balance,
                'amount' => round($take, 2),
            ];
            $remaining = round($remaining - $take, 2);
        }

        return $out;
    }

    public function invoiceOpenBalance(Invoice $invoice): float
    {
        if ($invoice->status === InvoiceStatus::CANCELLED) {
            return 0.0;
        }

        $paid = $this->clearedAllocated($invoice);
        $notes = $this->approvedNoteNet($invoice);

        return max(0, round((float) $invoice->grand_total - $paid - $notes, 2));
    }

    public function clearedAllocated(Invoice $invoice): float
    {
        return round((float) PaymentAllocation::query()
            ->where('invoice_id', $invoice->id)
            ->whereHas('receipt', fn ($q) => $q->where('status', PaymentReceiptStatus::CLEARED))
            ->sum('amount'), 2);
    }

    /**
     * Credit notes reduce receivable; debit notes increase it (net reduction).
     */
    public function approvedNoteNet(Invoice $invoice): float
    {
        $notes = $invoice->notes()
            ->where('status', NoteStatus::APPROVED->value)
            ->get();

        $credit = 0.0;
        $debit = 0.0;
        foreach ($notes as $note) {
            $total = (float) $note->amount + (float) $note->gst_amount;
            if ($note->type === NoteType::CREDIT) {
                $credit += $total;
            } else {
                $debit += $total;
            }
        }

        return round($credit - $debit, 2);
    }

    public function recomputeInvoiceStatus(Invoice $invoice): Invoice
    {
        if ($invoice->status === InvoiceStatus::CANCELLED) {
            return $invoice;
        }

        $balance = $this->invoiceOpenBalance($invoice);
        $paid = $this->clearedAllocated($invoice);

        if ($balance <= 0.0001) {
            $status = InvoiceStatus::PAID;
        } elseif ($paid > 0.0001 || abs($this->approvedNoteNet($invoice)) > 0.0001) {
            $status = InvoiceStatus::PARTIAL;
        } else {
            $status = InvoiceStatus::UNPAID;
        }

        // Preserve OVERDUE if still open and past due
        if ($status !== InvoiceStatus::PAID
            && $invoice->due_date
            && $invoice->due_date->lt(now()->startOfDay())
            && $balance > 0.0001) {
            $status = InvoiceStatus::OVERDUE;
        }

        if ($invoice->status !== $status) {
            $invoice->update(['status' => $status]);
        }

        return $invoice->fresh();
    }

    protected function notifyOwnerOfReceipt(PaymentReceipt $receipt, Customer $customer): void
    {
        $invoiceParts = $receipt->allocations
            ->filter(fn ($a) => $a->invoice_id)
            ->map(fn ($a) => $a->invoice?->invoice_number)
            ->filter()
            ->unique()
            ->values();

        $against = $invoiceParts->isNotEmpty()
            ? $invoiceParts->join(', ')
            : 'on account';

        $message = sprintf(
            '%s received against %s from %s via %s',
            format_inr($receipt->amount),
            $against,
            $customer->name,
            $receipt->mode?->value ?? '—',
        );

        $firstInvoiceId = $receipt->allocations
            ->filter(fn ($a) => $a->invoice_id)
            ->map(fn ($a) => (int) $a->invoice_id)
            ->first();

        $customer->owner?->notify(new PaymentReceivedNotification(
            'Payment received',
            $message,
            $receipt,
            array_filter([
                'customer_id' => $customer->id,
                'invoice_id' => $firstInvoiceId,
            ]),
        ));
    }
}

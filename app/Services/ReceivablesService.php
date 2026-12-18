<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\NoteStatus;
use App\Enums\NoteType;
use App\Enums\PaymentReceiptStatus;
use App\Models\CreditDebitNote;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PaymentAllocation;
use App\Models\PaymentReceipt;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReceivablesService
{
    public function __construct(private readonly PaymentService $payments) {}

    /**
     * @return array{billed:float,collected:float,outstanding:float,collection_rate:float}
     */
    public function summary(): array
    {
        $billed = (float) Invoice::query()
            ->where('status', '!=', InvoiceStatus::CANCELLED)
            ->sum('grand_total');

        $collected = (float) PaymentAllocation::query()
            ->whereNotNull('invoice_id')
            ->whereHas('receipt', fn ($q) => $q->where('status', PaymentReceiptStatus::CLEARED))
            ->sum('amount');

        // Credit notes reduce billed exposure
        $credits = (float) CreditDebitNote::query()
            ->where('type', NoteType::CREDIT)
            ->where('status', NoteStatus::APPROVED->value)
            ->get()
            ->sum(fn ($n) => (float) $n->amount + (float) $n->gst_amount);

        $debits = (float) CreditDebitNote::query()
            ->where('type', NoteType::DEBIT)
            ->where('status', NoteStatus::APPROVED->value)
            ->get()
            ->sum(fn ($n) => (float) $n->amount + (float) $n->gst_amount);

        $netBilled = max(0, $billed - $credits + $debits);
        $outstanding = $this->outstandingTotal();
        $rate = $netBilled > 0 ? round(($collected / $netBilled) * 100, 1) : 0.0;

        return [
            'billed' => round($netBilled, 2),
            'collected' => round($collected, 2),
            'outstanding' => round($outstanding, 2),
            'collection_rate' => $rate,
        ];
    }

    /**
     * Invoice balance still owed. A PDC that has not cleared does not reduce this.
     */
    public function openInvoiceBalance(Invoice $invoice): float
    {
        return $this->payments->invoiceOpenBalance($invoice);
    }

    public function outstandingTotal(): float
    {
        return round((float) Invoice::query()
            ->where('status', '!=', InvoiceStatus::CANCELLED)
            ->get()
            ->sum(fn (Invoice $invoice) => $this->openInvoiceBalance($invoice)), 2);
    }

    public function customerOutstanding(Customer $customer): float
    {
        return round((float) $customer->invoices()
            ->where('status', '!=', InvoiceStatus::CANCELLED)
            ->get()
            ->sum(fn (Invoice $invoice) => $this->openInvoiceBalance($invoice)), 2);
    }

    /**
     * Ageing by customer or salesperson.
     *
     * @return Collection<int, array>
     */
    public function ageing(string $groupBy = 'customer'): Collection
    {
        $invoices = Invoice::query()
            ->with(['customer.owner'])
            ->where('status', '!=', InvoiceStatus::CANCELLED)
            ->get()
            ->filter(fn (Invoice $i) => $this->openInvoiceBalance($i) > 0.0001);

        $groups = [];

        foreach ($invoices as $invoice) {
            $balance = $this->openInvoiceBalance($invoice);
            $days = $invoice->due_date
                ? max(0, (int) $invoice->due_date->startOfDay()->diffInDays(now()->startOfDay()))
                : 0;
            if ($invoice->due_date && $invoice->due_date->gte(now()->startOfDay())) {
                $days = 0;
            }

            $bucket = match (true) {
                $days <= 15 => 'b0_15',
                $days <= 30 => 'b16_30',
                $days <= 60 => 'b31_60',
                default => 'b60',
            };

            if ($groupBy === 'salesperson') {
                $key = (string) ($invoice->customer?->owner_id ?? 0);
                $label = $invoice->customer?->owner?->name ?? 'Unassigned';
                $meta = ['owner_id' => $invoice->customer?->owner_id];
            } else {
                $key = (string) $invoice->customer_id;
                $label = $invoice->customer?->name ?? '—';
                $meta = [
                    'customer_id' => $invoice->customer_id,
                    'customer_code' => $invoice->customer?->customer_code,
                ];
            }

            if (! isset($groups[$key])) {
                $groups[$key] = array_merge($meta, [
                    'key' => $key,
                    'label' => $label,
                    'total' => 0.0,
                    'b0_15' => 0.0,
                    'b16_30' => 0.0,
                    'b31_60' => 0.0,
                    'b60' => 0.0,
                ]);
            }

            $groups[$key][$bucket] = round($groups[$key][$bucket] + $balance, 2);
            $groups[$key]['total'] = round($groups[$key]['total'] + $balance, 2);
        }

        return collect($groups)->sortByDesc('total')->values();
    }

    /**
     * Running ledger for a customer.
     *
     * @return list<array{date:string,type:string,ref:string,debit:float,credit:float,balance:float,meta?:array}>
     */
    public function customerLedger(Customer $customer): array
    {
        $entries = collect();

        foreach ($customer->invoices()->where('status', '!=', InvoiceStatus::CANCELLED)->get() as $inv) {
            $entries->push([
                'date' => $inv->invoice_date?->toDateString() ?? $inv->created_at?->toDateString(),
                'sort' => ($inv->invoice_date?->timestamp ?? 0) * 10 + 1,
                'type' => 'INVOICE',
                'ref' => $inv->invoice_number,
                'particular' => 'Goods sold',
                'against' => $inv->invoice_number,
                'debit' => (float) $inv->grand_total,
                'credit' => 0.0,
                'meta' => ['invoice_id' => $inv->id],
            ]);
        }

        foreach ($customer->invoices()->where('status', InvoiceStatus::CANCELLED)->get() as $inv) {
            $entries->push([
                'date' => $inv->invoice_date?->toDateString(),
                'sort' => ($inv->invoice_date?->timestamp ?? 0) * 10 + 1,
                'type' => 'INVOICE',
                'ref' => $inv->invoice_number.' (cancelled)',
                'particular' => 'Goods sold',
                'against' => $inv->invoice_number.' (cancelled)',
                'debit' => (float) $inv->grand_total,
                'credit' => 0.0,
                'meta' => ['invoice_id' => $inv->id],
            ]);
        }

        $receipts = PaymentReceipt::query()
            ->where('customer_id', $customer->id)
            ->where('status', PaymentReceiptStatus::CLEARED)
            ->with('allocations.invoice')
            ->get();

        foreach ($receipts as $r) {
            $against = $r->allocations
                ->map(fn ($allocation) => $allocation->invoice?->invoice_number)
                ->filter()
                ->unique()
                ->implode(', ');
            $how = trim(($r->mode?->value ?? '').($r->reference_no ? ' · '.$r->reference_no : ''));
            $entries->push([
                'date' => $r->receipt_date?->toDateString(),
                'sort' => ($r->receipt_date?->timestamp ?? 0) * 10 + 2,
                'type' => 'RECEIPT',
                'ref' => $r->receipt_number.' · '.$r->mode?->value,
                'particular' => 'Payment received'.($how !== '' ? ' · '.$how : ''),
                'against' => $against !== '' ? $against : 'On account',
                'debit' => 0.0,
                'credit' => round((float) $r->allocations->whereNotNull('invoice_id')->sum('amount'), 2),
                'meta' => ['receipt_id' => $r->id],
            ]);
        }

        $notes = CreditDebitNote::query()
            ->where('customer_id', $customer->id)
            ->where('status', NoteStatus::APPROVED->value)
            ->with('invoice')
            ->get();

        foreach ($notes as $n) {
            $total = (float) $n->amount + (float) $n->gst_amount;
            $isCredit = $n->type === NoteType::CREDIT;
            $entries->push([
                'date' => $n->updated_at?->toDateString() ?? $n->created_at?->toDateString(),
                'sort' => ($n->updated_at?->timestamp ?? 0) * 10 + 3,
                'type' => $n->type->value.'_NOTE',
                'ref' => $n->note_number,
                'particular' => $isCredit ? 'Credit note' : 'Debit note',
                'against' => $n->invoice?->invoice_number ?? $n->note_number,
                'debit' => $isCredit ? 0.0 : $total,
                'credit' => $isCredit ? $total : 0.0,
                'meta' => ['note_id' => $n->id],
            ]);
        }

        $sorted = $entries->sortBy(['date', 'sort'])->values();
        $running = 0.0;
        $ledger = [];

        foreach ($sorted as $row) {
            $running = round($running + $row['debit'] - $row['credit'], 2);
            $ledger[] = [
                'date' => $row['date'],
                'type' => $row['type'],
                'ref' => $row['ref'],
                'particular' => $row['particular'] ?? $row['type'],
                'against' => $row['against'] ?? $row['ref'],
                'debit' => $row['debit'],
                'credit' => $row['credit'],
                'balance' => $running,
                'meta' => $row['meta'] ?? [],
            ];
        }

        return $ledger;
    }

    /**
     * One row per customer: total debit, total credit, and what they still owe.
     *
     * @return Collection<int, array{id:int,name:string,code:string,city:string,debit:float,credit:float,balance:float}>
     */
    public function customerBalances(): Collection
    {
        $debits = Invoice::query()
            ->selectRaw('customer_id, SUM(grand_total) as total')
            ->groupBy('customer_id')
            ->pluck('total', 'customer_id');

        $credits = PaymentAllocation::query()
            ->selectRaw('payment_receipts.customer_id as customer_id, SUM(payment_allocations.amount) as total')
            ->join('payment_receipts', 'payment_receipts.id', '=', 'payment_allocations.receipt_id')
            ->whereNotNull('payment_allocations.invoice_id')
            ->where('payment_receipts.status', PaymentReceiptStatus::CLEARED->value)
            ->whereNull('payment_receipts.deleted_at')
            ->groupBy('payment_receipts.customer_id')
            ->pluck('total', 'customer_id');

        $noteDebit = [];
        $noteCredit = [];
        foreach (CreditDebitNote::query()->where('status', NoteStatus::APPROVED->value)->get(['customer_id', 'type', 'amount', 'gst_amount']) as $note) {
            $total = (float) $note->amount + (float) $note->gst_amount;
            $bucket = $note->type === NoteType::CREDIT ? 'credit' : 'debit';
            if ($bucket === 'credit') {
                $noteCredit[$note->customer_id] = round(($noteCredit[$note->customer_id] ?? 0) + $total, 2);
            } else {
                $noteDebit[$note->customer_id] = round(($noteDebit[$note->customer_id] ?? 0) + $total, 2);
            }
        }

        return Customer::query()
            ->orderBy('name')
            ->get(['id', 'name', 'customer_code', 'city'])
            ->map(function (Customer $customer) use ($debits, $credits, $noteDebit, $noteCredit) {
                $debit = round((float) ($debits[$customer->id] ?? 0) + ($noteDebit[$customer->id] ?? 0), 2);
                $credit = round((float) ($credits[$customer->id] ?? 0) + ($noteCredit[$customer->id] ?? 0), 2);

                return [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'code' => $customer->customer_code,
                    'city' => $customer->city,
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance' => round($debit - $credit, 2),
                ];
            })
            ->values();
    }

    public function ledgerCsv(Customer $customer): string
    {
        $rows = $this->customerLedger($customer);
        $lines = ['Date,Type,Reference,Debit,Credit,Balance'];
        foreach ($rows as $r) {
            $lines[] = sprintf(
                '%s,%s,"%s",%.2f,%.2f,%.2f',
                $r['date'],
                $r['type'],
                str_replace('"', "''", $r['ref']),
                $r['debit'],
                $r['credit'],
                $r['balance'],
            );
        }

        return implode("\n", $lines)."\n";
    }
}

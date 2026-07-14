<?php

namespace App\Services;

use App\Enums\ApprovalType;
use App\Enums\InvoiceStatus;
use App\Enums\NoteStatus;
use App\Enums\NoteType;
use App\Models\CreditDebitNote;
use App\Models\Invoice;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class NoteService
{
    public function __construct(
        private readonly ApprovalService $approvals,
        private readonly NumberSeriesService $numbers,
        private readonly StorageService $storage,
        private readonly PaymentService $payments,
    ) {}

    /**
     * @param  array{invoice_id:int,type:string,amount:float|string,gst_amount?:float|string,reason:string}  $data
     * @param  list<UploadedFile>  $evidence
     */
    public function submit(array $data, User $by, array $evidence = []): CreditDebitNote
    {
        return DB::transaction(function () use ($data, $by, $evidence) {
            $invoice = Invoice::with('customer')->findOrFail($data['invoice_id']);
            if ($invoice->status === InvoiceStatus::CANCELLED) {
                throw new InvalidArgumentException('Cannot raise a note against a cancelled invoice.');
            }

            $type = NoteType::from($data['type']);
            $amount = round((float) $data['amount'], 2);
            $gst = round((float) ($data['gst_amount'] ?? 0), 2);
            if ($amount <= 0) {
                throw new InvalidArgumentException('Note amount must be positive.');
            }

            $note = CreditDebitNote::create([
                'note_number' => 'TMP-'.strtoupper(uniqid()),
                'type' => $type,
                'invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'amount' => $amount,
                'gst_amount' => $gst,
                'reason' => $data['reason'],
                'status' => NoteStatus::PENDING->value,
            ]);

            foreach ($evidence as $file) {
                if ($file instanceof UploadedFile) {
                    $this->storage->attachMedia($note, $file, 'evidence');
                }
            }

            $approvalType = $type === NoteType::CREDIT
                ? ApprovalType::CREDIT_NOTE
                : ApprovalType::DEBIT_NOTE;

            $request = $this->approvals->create(
                $approvalType,
                $by,
                [
                    'note_id' => $note->id,
                    'invoice_id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'type' => $type->value,
                    'amount' => $amount,
                    'gst_amount' => $gst,
                    'reason' => $data['reason'],
                ],
                [
                    'risk_summary' => sprintf(
                        '%s note %s + GST %s on %s — %s',
                        $type->value,
                        format_inr($amount),
                        format_inr($gst),
                        $invoice->invoice_number,
                        $data['reason'],
                    ),
                    'customer' => $invoice->customer?->name,
                ],
                $note,
            );

            $note->update(['approval_request_id' => $request->id]);

            return $note->fresh(['invoice', 'customer', 'approvalRequest']);
        });
    }

    public function activateApproved(CreditDebitNote $note): CreditDebitNote
    {
        return DB::transaction(function () use ($note) {
            $note = CreditDebitNote::query()->whereKey($note->id)->lockForUpdate()->firstOrFail();
            if ($note->status === NoteStatus::APPROVED->value) {
                return $note;
            }

            $series = $note->type === NoteType::CREDIT ? 'CN' : 'DN';
            $note->update([
                'note_number' => $this->numbers->next($series),
                'status' => NoteStatus::APPROVED->value,
            ]);

            $invoice = $note->invoice()->lockForUpdate()->first();
            if ($invoice) {
                $total = (float) $note->amount + (float) $note->gst_amount;

                // Full-value credit note cancels the invoice
                if ($note->type === NoteType::CREDIT && $total + 0.0001 >= (float) $invoice->grand_total) {
                    $invoice->update(['status' => InvoiceStatus::CANCELLED]);
                } else {
                    $this->payments->recomputeInvoiceStatus($invoice);
                }
            }

            return $note->fresh(['invoice']);
        });
    }

    public function reject(CreditDebitNote $note): void
    {
        $note->update(['status' => NoteStatus::REJECTED->value]);
    }
}

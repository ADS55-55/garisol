<?php

namespace App\Livewire\Accounts;

use App\Enums\InvoiceStatus;
use App\Enums\NoteType;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\ReturnCase;
use App\Services\NoteService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.garrisol')]
class RaiseNotePage extends Component
{
    use WithFileUploads;

    public string $workspace = 'ACCOUNTS';

    public string $type = 'credit';

    public ?int $customerId = null;

    public ?int $invoiceId = null;

    public string $amount = '';

    public string $reason = '';

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $evidence = [];

    public ?int $returnCaseId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.create'), 403);
        $this->type = strtolower((string) request('type', 'credit')) === 'debit' ? 'debit' : 'credit';
        $this->returnCaseId = request()->integer('return_case') ?: null;

        $invoiceId = request()->integer('invoice');
        if ($invoiceId > 0) {
            $invoice = Invoice::query()->find($invoiceId);
            if ($invoice) {
                $this->customerId = $invoice->customer_id;
                $this->invoiceId = $invoice->id;
                $this->amount = (string) ($invoice->balance > 0 ? $invoice->balance : $invoice->grand_total);
            }
        }
    }

    public function updatedCustomerId(): void
    {
        $this->invoiceId = null;
        $this->amount = '';
        $this->resetValidation();
    }

    public function updatedInvoiceId(): void
    {
        $invoice = $this->invoiceId ? Invoice::query()->find($this->invoiceId) : null;
        $this->amount = $invoice
            ? (string) ($invoice->balance > 0 ? $invoice->balance : $invoice->grand_total)
            : '';
    }

    public function save(NoteService $notes): void
    {
        if ($this->type === 'debit' && $this->evidence === []) {
            throw ValidationException::withMessages(['evidence' => 'A debit note needs a file before it can be sent.']);
        }

        $this->validate([
            'customerId' => ['required', 'exists:customers,id'],
            'invoiceId' => ['required', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:2000'],
            'evidence' => ['nullable', 'array', 'max:5'],
            'evidence.*' => ['file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,webp'],
        ]);

        $invoice = Invoice::query()->findOrFail($this->invoiceId);
        if ((int) $invoice->customer_id !== (int) $this->customerId) {
            $this->addError('invoiceId', 'Choose an invoice for this customer.');

            return;
        }
        if ($invoice->status === InvoiceStatus::CANCELLED) {
            $this->addError('invoiceId', 'That invoice is cancelled.');

            return;
        }
        if (round((float) $this->amount, 2) - (float) $invoice->grand_total > 0.009) {
            $this->addError('amount', 'That is above the invoice total.');

            return;
        }

        try {
            $note = $notes->submit([
                'invoice_id' => $invoice->id,
                'type' => $this->type === 'debit' ? NoteType::DEBIT->value : NoteType::CREDIT->value,
                'amount' => round((float) $this->amount, 2),
                'gst_amount' => 0,
                'reason' => $this->reason,
            ], auth()->user(), $this->evidence);
        } catch (\InvalidArgumentException $e) {
            $this->addError('reason', $e->getMessage());

            return;
        }

        if ($this->returnCaseId) {
            ReturnCase::query()->whereKey($this->returnCaseId)->update(['note_id' => $note->id]);
        }

        session()->flash('flash', ($this->type === 'debit' ? 'Debit' : 'Credit').' note sent for approval.');

        $this->redirect(route('accounts.notes', ['type' => $this->type]), navigate: true);
    }

    public function render()
    {
        $isDebit = $this->type === 'debit';
        $invoices = $this->customerId
            ? Invoice::query()
                ->where('customer_id', $this->customerId)
                ->where('status', '!=', InvoiceStatus::CANCELLED)
                ->orderByDesc('invoice_date')
                ->get()
            : collect();

        return view('livewire.accounts.raise-note-page', [
            'isDebit' => $isDebit,
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name']),
            'invoices' => $invoices,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => $isDebit ? 'Raise debit note' : 'Raise credit note',
        ]);
    }
}

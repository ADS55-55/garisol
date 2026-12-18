<?php

namespace App\Livewire\Ops;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMode;
use App\Models\Customer;
use App\Models\Invoice;
use App\Services\PaymentService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.garrisol')]
class RecordCollectionPage extends Component
{
    public string $workspace = 'ACCOUNTS';

    public ?int $customerId = null;

    /** @var list<int> */
    public array $invoiceIds = [];

    /** @var array<int|string, string> */
    public array $received = [];

    public string $amount = '';

    public string $mode = 'NEFT';

    public string $paidOn = '';

    public string $chequeDate = '';

    public string $reference = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.create'), 403);
        $this->paidOn = now()->toDateString();
        $customer = request()->integer('customer');
        if ($customer > 0) {
            $this->customerId = $customer;
        }
    }

    public function updatedCustomerId(): void
    {
        $this->invoiceIds = [];
        $this->received = [];
        $this->amount = '';
        $this->reference = '';
        $this->resetValidation();
    }

    public function updatedInvoiceIds(): void
    {
        $open = $this->customerOpenInvoices()->keyBy('id');
        $next = [];
        foreach (array_filter($this->invoiceIds) as $id) {
            $key = (string) (int) $id;
            $invoice = $open->get((int) $key);
            $next[$key] = array_key_exists($key, $this->received)
                ? (string) $this->received[$key]
                : ($invoice ? (string) $invoice->balance : '');
        }
        $this->received = $next;
        $this->syncTotal();
    }

    public function updatedReceived(): void
    {
        $this->syncTotal();
    }

    public function save(PaymentService $payments)
    {
        $this->validate([
            'customerId' => ['required', 'exists:customers,id'],
            'invoiceIds' => ['required', 'array', 'min:1'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'mode' => ['required', Rule::in(array_column(PaymentMode::cases(), 'value'))],
            'paidOn' => ['required', 'date'],
            'chequeDate' => [Rule::requiredIf($this->mode === PaymentMode::PDC->value), 'nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:80'],
        ]);

        $ids = array_values(array_filter(array_map('intval', $this->invoiceIds)));
        $invoices = $this->customerOpenInvoices()->whereIn('id', $ids)->values();
        if ($invoices->isEmpty()) {
            $this->addError('invoiceIds', 'Choose at least one invoice.');

            return;
        }

        $allocations = [];
        foreach ($invoices as $invoice) {
            $line = round((float) ($this->received[(string) $invoice->id] ?? 0), 2);
            if ($line <= 0) {
                $this->addError('received.'.$invoice->id, 'Enter how much is received on '.$invoice->invoice_number.'.');

                return;
            }
            if ($line - $invoice->balance > 0.009) {
                $this->addError('received.'.$invoice->id, 'That is above the open balance on '.$invoice->invoice_number.'.');

                return;
            }
            $allocations[] = ['invoice_id' => $invoice->id, 'amount' => $line];
        }

        $amount = round(array_sum(array_column($allocations, 'amount')), 2);
        $this->amount = (string) $amount;

        $payments->record([
            'customer_id' => $this->customerId,
            'receipt_date' => $this->paidOn,
            'amount' => $amount,
            'mode' => $this->mode,
            'reference_no' => $this->reference ?: null,
            'cheque_date' => $this->chequeDate ?: null,
            'allocations' => $allocations,
        ], auth()->user());

        $clubbed = count($allocations) > 1;
        session()->flash('flash', ($clubbed ? 'Clubbed collection' : 'Collection').' recorded · '.$this->mode.'.');

        return $this->redirect(route('accounts.receivables'), navigate: true);
    }

    public function render()
    {
        return view('livewire.ops.record-collection-page', [
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name', 'customer_code']),
            'openInvoices' => $this->customerId ? $this->customerOpenInvoices() : collect(),
            'modes' => PaymentMode::cases(),
            'selectedInvoices' => $this->selectedInvoices(),
            'selectedOpen' => $this->selectedInvoiceOpen(),
            'selectedCount' => $this->selectedInvoices()->count(),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Record collection']);
    }

    private function customerOpenInvoices()
    {
        if (! $this->customerId) {
            return collect();
        }

        return Invoice::query()
            ->where('customer_id', $this->customerId)
            ->whereNotIn('status', [InvoiceStatus::PAID, InvoiceStatus::CANCELLED])
            ->orderBy('invoice_date')
            ->get()
            ->filter(fn (Invoice $invoice) => $invoice->balance > 0.009)
            ->values();
    }

    private function selectedInvoices()
    {
        $ids = array_values(array_filter(array_map('intval', $this->invoiceIds)));
        if ($ids === []) {
            return collect();
        }

        return $this->customerOpenInvoices()->whereIn('id', $ids)->values();
    }

    private function selectedInvoiceOpen(): float
    {
        return round($this->selectedInvoices()->sum(fn (Invoice $invoice) => $invoice->balance), 2);
    }

    private function syncTotal(): void
    {
        $sum = 0.0;
        foreach ($this->received as $value) {
            if (is_numeric($value)) {
                $sum += (float) $value;
            }
        }
        $this->amount = $sum > 0 ? (string) round($sum, 2) : '';
    }
}

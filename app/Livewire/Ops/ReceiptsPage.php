<?php

namespace App\Livewire\Ops;

use App\Enums\PaymentMode;
use App\Enums\PaymentReceiptStatus;
use App\Http\Requests\Ops\StorePaymentReceiptRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PaymentReceipt;
use App\Services\PaymentService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Payment Receipts')]
class ReceiptsPage extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public string $workspace = 'ACCOUNTS';

    public string $mode = '';

    #[Url]
    public string $tab = 'receipts';

    public bool $showModal = false;

    public string $customerSearch = '';

    public ?int $customerId = null;

    public array $form = [];

    /** @var array<int, bool> */
    public array $selectedInvoices = [];

    /** @var array<int, string|float> invoice_id => amount */
    public array $allocationAmounts = [];

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('accounts.view'), 403);
        $this->resetForm();
    }

    public function updatedCustomerId($value): void
    {
        if ($value) {
            $this->selectCustomer((int) $value);
        }
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode;
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->resetPage();
    }

    public function openModal(): void
    {
        abort_unless(auth()->user()->can('accounts.create'), 403);
        $this->resetForm();
        $this->showModal = true;
    }

    public function resetForm(): void
    {
        $this->customerId = null;
        $this->customerSearch = '';
        $this->selectedInvoices = [];
        $this->allocationAmounts = [];
        $this->form = [
            'receipt_date' => now()->toDateString(),
            'amount' => '',
            'mode' => PaymentMode::UPI->value,
            'reference_no' => '',
            'bank_name' => '',
            'cheque_date' => '',
            'remarks' => '',
        ];
    }

    public function selectCustomer(int $id): void
    {
        $this->customerId = $id;
        $this->customerSearch = '';
        $this->selectedInvoices = [];
        $this->allocationAmounts = [];
        $this->autoAllocate();
    }

    public function updatedFormAmount(): void
    {
        $this->autoAllocate();
    }

    public function updatedSelectedInvoices(): void
    {
        $this->autoAllocate();
    }

    public function autoAllocate(): void
    {
        if (! $this->customerId) {
            return;
        }

        $amount = (float) ($this->form['amount'] ?? 0);
        $customer = Customer::find($this->customerId);
        if (! $customer || $amount <= 0) {
            return;
        }

        $open = Invoice::query()
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', [\App\Enums\InvoiceStatus::PAID, \App\Enums\InvoiceStatus::CANCELLED])
            ->orderBy('due_date')
            ->orderBy('invoice_date')
            ->get()
            ->filter(fn (Invoice $i) => $i->balance > 0.0001);

        // If none selected yet, select all open
        if (collect($this->selectedInvoices)->filter()->isEmpty()) {
            foreach ($open as $inv) {
                $this->selectedInvoices[$inv->id] = true;
            }
        }

        $remaining = $amount;
        $this->allocationAmounts = [];
        foreach ($open as $inv) {
            if (! ($this->selectedInvoices[$inv->id] ?? false)) {
                continue;
            }
            if ($remaining <= 0.0001) {
                $this->allocationAmounts[$inv->id] = 0;
                continue;
            }
            $take = min($inv->balance, $remaining);
            $this->allocationAmounts[$inv->id] = round($take, 2);
            $remaining = round($remaining - $take, 2);
        }
    }

    public function save(PaymentService $payments): void
    {
        abort_unless(auth()->user()->can('accounts.create'), 403);

        $allocations = [];
        foreach ($this->allocationAmounts as $invoiceId => $amt) {
            $amt = round((float) $amt, 2);
            if ($amt <= 0) {
                continue;
            }
            if (! ($this->selectedInvoices[$invoiceId] ?? false)) {
                continue;
            }
            $allocations[] = ['invoice_id' => (int) $invoiceId, 'amount' => $amt];
        }

        $payload = array_merge($this->form, [
            'customer_id' => $this->customerId,
            'allocations' => $allocations,
        ]);

        $validated = Validator::make($payload, (new StorePaymentReceiptRequest)->rules())->validate();

        try {
            $receipt = $payments->record($validated, auth()->user());
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }

        $this->flash = "Receipt {$receipt->receipt_number} recorded ({$receipt->status->value}).";
        $this->showModal = false;
        $this->resetForm();
    }

    public function clearPdc(int $id, PaymentService $payments): void
    {
        abort_unless(auth()->user()->can('accounts.edit'), 403);
        try {
            $receipt = $payments->clearPdc(PaymentReceipt::findOrFail($id), auth()->user());
            $this->flash = "{$receipt->receipt_number} marked CLEARED.";
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()]);
        }
    }

    public function bouncePdc(int $id, PaymentService $payments): void
    {
        abort_unless(auth()->user()->can('accounts.edit'), 403);
        try {
            $receipt = $payments->bouncePdc(PaymentReceipt::findOrFail($id), auth()->user());
            $this->flash = "{$receipt->receipt_number} marked BOUNCED.";
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()]);
        }
    }

    public function render()
    {
        $receipts = PaymentReceipt::query()
            ->with(['customer.owner', 'recordedBy', 'allocations'])
            ->when($this->mode !== '', fn ($q) => $q->where('mode', $this->mode))
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('receipt_number', 'like', $term)
                    ->orWhere('reference_no', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)));
            })
            ->latest('receipt_date')
            ->paginate($this->perPage);

        $customers = collect();
        $openInvoices = collect();
        if ($this->showModal) {
            if ($this->customerId) {
                $openInvoices = Invoice::query()
                    ->where('customer_id', $this->customerId)
                    ->whereNotIn('status', [\App\Enums\InvoiceStatus::PAID, \App\Enums\InvoiceStatus::CANCELLED])
                    ->orderBy('due_date')
                    ->orderBy('invoice_date')
                    ->get()
                    ->filter(fn (Invoice $i) => $i->balance > 0.0001)
                    ->values();
            } elseif (strlen($this->customerSearch) >= 2) {
                $term = '%'.$this->customerSearch.'%';
                $customers = Customer::query()
                    ->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('customer_code', 'like', $term))
                    ->orderBy('name')
                    ->limit(12)
                    ->get();
            }
        }

        $selectedCustomer = $this->customerId ? Customer::find($this->customerId) : null;
        $allocTotal = round(collect($this->allocationAmounts)->sum(fn ($v, $id) => ($this->selectedInvoices[$id] ?? false) ? (float) $v : 0), 2);
        $onAccount = max(0, round((float) ($this->form['amount'] ?? 0) - $allocTotal, 2));

        $month = PaymentReceipt::query()
            ->where('status', PaymentReceiptStatus::CLEARED)
            ->whereDate('receipt_date', '>=', now()->startOfMonth())
            ->get();
        $held = PaymentReceipt::query()->where('status', PaymentReceiptStatus::PENDING_PDC)->get();
        $topMode = $month->groupBy(fn ($r) => $r->mode?->value)->map(fn ($g) => (float) $g->sum('amount'))->sortDesc();

        return view('livewire.ops.receipts-page', [
            'receipts' => $receipts,
            'kpis' => [
                'collected' => (float) $month->sum('amount'),
                'count' => $month->count(),
                'on_account' => (float) PaymentReceipt::query()->with('allocations')->where('status', PaymentReceiptStatus::CLEARED)->get()
                    ->sum(fn ($r) => max(0, (float) $r->amount - (float) $r->allocations->sum('amount'))),
                'pdc' => (float) $held->sum('amount'),
                'pdc_count' => $held->count(),
                'top_mode' => $topMode->keys()->first() ?: '—',
            ],
            'customerOptions' => Customer::query()->orderBy('name')->limit(200)->get(),
            'pdcs' => collect(),
            'customers' => $customers,
            'openInvoices' => $openInvoices,
            'selectedCustomer' => $selectedCustomer,
            'modes' => PaymentMode::cases(),
            'allocTotal' => $allocTotal,
            'onAccount' => $onAccount,
            'canCreate' => auth()->user()->can('accounts.create'),
            'canEdit' => auth()->user()->can('accounts.edit'),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Payment Receipts',
        ]);
    }
}

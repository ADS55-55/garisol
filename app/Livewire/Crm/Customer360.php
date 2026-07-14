<?php

namespace App\Livewire\Crm;

use App\Enums\ApprovalType;
use App\Enums\CustomerPriceStatus;
use App\Http\Requests\Crm\RequestCreditChangeRequest;
use App\Http\Requests\Crm\StoreSpecialRateRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\PaymentTerm;
use App\Models\Product;
use App\Services\ApprovalService;
use App\Services\ReceivablesService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.garrisol')]
#[Title('Customer 360')]
class Customer360 extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public string $workspace = 'CRM';

    public Customer $customer;

    #[Url]
    public string $tab = 'profile';

    public bool $showCreditModal = false;

    public bool $showRateModal = false;

    public array $creditForm = [];

    public array $rateForm = [];

    public string $flash = '';

    public function mount(Customer $customer): void
    {
        $this->authorize('view', $customer);
        $this->customer = $customer;
        $this->creditForm = [
            'credit_limit' => $this->customer->credit_limit,
            'credit_period_days' => $this->customer->credit_period_days,
            'payment_term_id' => $this->customer->payment_term_id,
            'note' => '',
        ];
        $this->rateForm = [
            'product_id' => null,
            'special_rate' => null,
            'valid_from' => now()->toDateString(),
            'valid_to' => null,
        ];
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->resetPage();
    }

    public function openCreditModal(): void
    {
        $this->authorize('update', $this->customer);
        $this->creditForm = [
            'credit_limit' => $this->customer->credit_limit,
            'credit_period_days' => $this->customer->credit_period_days,
            'payment_term_id' => $this->customer->payment_term_id,
            'note' => '',
        ];
        $this->showCreditModal = true;
    }

    public function submitCreditChange(ApprovalService $approvals): void
    {
        $this->authorize('update', $this->customer);
        $validated = Validator::make($this->creditForm, (new RequestCreditChangeRequest)->rules())->validate();

        $payload = [
            'customer_id' => $this->customer->id,
            'credit_limit' => $validated['credit_limit'],
            'credit_period_days' => $validated['credit_period_days'],
            'payment_term_id' => $validated['payment_term_id'] ?? $this->customer->payment_term_id,
            'note' => $validated['note'] ?? null,
        ];

        $context = [
            'current_credit_limit' => (float) $this->customer->credit_limit,
            'current_credit_period_days' => $this->customer->credit_period_days,
            'risk_summary' => sprintf(
                'Credit change requested: %s / %sd (was %s / %sd)',
                format_inr($payload['credit_limit']),
                $payload['credit_period_days'],
                format_inr($this->customer->credit_limit),
                $this->customer->credit_period_days,
            ),
        ];

        $approvals->create(ApprovalType::CREDIT_PERIOD, auth()->user(), $payload, $context, $this->customer);
        $this->flash = 'Credit change submitted for approval — not saved directly.';
        $this->showCreditModal = false;
    }

    public function openRateModal(): void
    {
        $this->authorize('update', $this->customer);
        $this->rateForm = [
            'product_id' => null,
            'special_rate' => null,
            'valid_from' => now()->toDateString(),
            'valid_to' => null,
        ];
        $this->showRateModal = true;
    }

    public function submitSpecialRate(ApprovalService $approvals): void
    {
        $this->authorize('update', $this->customer);
        $validated = Validator::make($this->rateForm, (new StoreSpecialRateRequest)->rules())->validate();

        $product = Product::findOrFail($validated['product_id']);
        $price = CustomerPrice::create([
            'customer_id' => $this->customer->id,
            'product_id' => $product->id,
            'special_rate' => $validated['special_rate'],
            'valid_from' => $validated['valid_from'],
            'valid_to' => $validated['valid_to'] ?? null,
            'status' => CustomerPriceStatus::PENDING,
        ]);

        $belowFloor = (float) $validated['special_rate'] < (float) $product->floor_price;

        $approvals->create(
            ApprovalType::SPECIAL_RATE,
            auth()->user(),
            [
                'customer_price_id' => $price->id,
                'customer_id' => $this->customer->id,
                'product_id' => $product->id,
                'special_rate' => $validated['special_rate'],
                'valid_from' => $validated['valid_from'],
                'valid_to' => $validated['valid_to'] ?? null,
                'below_floor' => $belowFloor,
                'floor_price' => $product->floor_price,
                'standard_price' => $product->standard_price,
            ],
            [
                'product' => $product->name,
                'item_code' => $product->item_code,
                'risk_summary' => $belowFloor
                    ? 'Special rate '.format_inr($validated['special_rate']).' is below floor '.format_inr($product->floor_price)
                    : null,
            ],
            $price,
        );

        $this->flash = 'Special rate submitted for approval.';
        $this->showRateModal = false;
    }

    public function exportLedgerCsv(ReceivablesService $receivables): StreamedResponse
    {
        $this->authorize('view', $this->customer);
        $csv = $receivables->ledgerCsv($this->customer);
        $filename = ($this->customer->customer_code ?: 'customer').'-ledger.csv';

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function render(ReceivablesService $receivables)
    {
        $prices = collect();
        $visits = collect();
        $audits = collect();
        $orders = collect();
        $invoices = collect();
        $payments = collect();
        $ledger = [];

        if ($this->tab === 'prices') {
            $prices = $this->customer->prices()->with('product')->latest()->paginate($this->perPage);
        }

        if ($this->tab === 'orders') {
            $orders = $this->customer->salesOrders()
                ->with('owner')
                ->latest('order_date')
                ->paginate($this->perPage);
        }

        if ($this->tab === 'invoices') {
            $invoices = $this->customer->invoices()
                ->with('allocations')
                ->latest('invoice_date')
                ->paginate($this->perPage);
        }

        if ($this->tab === 'payments') {
            $payments = $this->customer->paymentReceipts()
                ->with('recordedBy')
                ->latest('receipt_date')
                ->paginate($this->perPage);
        }

        if ($this->tab === 'ledger') {
            $ledger = $receivables->customerLedger($this->customer);
        }

        if ($this->tab === 'visits') {
            $visits = $this->customer->visits()->with('by')->latest('visit_date')->paginate($this->perPage);
        }

        if ($this->tab === 'audit') {
            $audits = AuditLog::query()
                ->where(function ($q) {
                    $q->where(function ($inner) {
                        $inner->where('entity_type', Customer::class)
                            ->where('entity_id', $this->customer->id);
                    })->orWhere(function ($inner) {
                        $inner->where('entity_type', CustomerPrice::class)
                            ->whereIn('entity_id', $this->customer->prices()->pluck('id'));
                    });
                })
                ->with('user')
                ->latest('created_at')
                ->paginate($this->perPage);
        }

        return view('livewire.crm.customer-360', [
            'prices' => $prices,
            'visits' => $visits,
            'audits' => $audits,
            'orders' => $orders,
            'invoices' => $invoices,
            'payments' => $payments,
            'ledger' => $ledger,
            'terms' => PaymentTerm::orderBy('label')->get(),
            'products' => Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'item_code', 'standard_price', 'floor_price']),
            'docs' => [
                'gst_cert' => $this->customer->getFirstMedia('gst_cert'),
                'pan' => $this->customer->getFirstMedia('pan'),
                'cheque_leaf' => $this->customer->getFirstMedia('cheque_leaf'),
            ],
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => $this->customer->name,
        ]);
    }
}

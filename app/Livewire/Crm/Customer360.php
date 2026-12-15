<?php

namespace App\Livewire\Crm;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\CustomerPriceStatus;
use App\Enums\CustomerStatus;
use App\Enums\PaymentReceiptStatus;
use App\Enums\SalesOrderStatus;
use App\Http\Requests\Crm\RequestCreditChangeRequest;
use App\Http\Requests\Crm\StoreBuyerLoginRequest;
use App\Http\Requests\Crm\StoreSpecialRateRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\PaymentTerm;
use App\Models\Product;
use App\Services\ApprovalService;
use App\Services\AuditService;
use App\Services\CreditService;
use App\Services\GradeService;
use App\Services\PricingService;
use App\Services\ReceivablesService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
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
    public string $tab = 'overview';

    public bool $showCreditModal = false;

    public bool $showRateModal = false;

    public bool $showBuyerLoginModal = false;

    public array $creditForm = [];

    public array $rateForm = [];

    public array $buyerLoginForm = [
        'password' => '',
        'password_confirmation' => '',
    ];

    public string $flash = '';

    public string $priceSearch = '';

    public string $priceCategory = '';

    public string $priceFilter = 'all';

    public function mount(Customer $customer): void
    {
        $this->authorize('view', $customer);
        $this->customer = $customer->loadMissing(['owner', 'paymentTerm', 'grade']);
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

        if (! in_array($this->tab, $this->allowedTabs(), true)) {
            $this->tab = 'overview';
        }
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, $this->allowedTabs(), true)) {
            $tab = 'overview';
        }

        $this->tab = $tab;
        $this->resetPage();
    }

    public function setPriceCategory(string $id): void
    {
        $this->priceCategory = $id;
        $this->resetPage();
    }

    public function updatedPriceSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPriceFilter(): void
    {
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

    public function openBuyerLoginModal(): void
    {
        $this->authorize('update', $this->customer);
        $this->resetValidation();
        $this->buyerLoginForm = [
            'password' => '',
            'password_confirmation' => '',
        ];
        $this->showBuyerLoginModal = true;
    }

    public function saveBuyerLogin(AuditService $audit): void
    {
        $this->authorize('update', $this->customer);

        $validated = Validator::make(
            $this->buyerLoginForm,
            (new StoreBuyerLoginRequest)->rules(),
            (new StoreBuyerLoginRequest)->messages(),
        )->validate();

        $wasEnabled = $this->customer->hasBuyerLogin();

        $this->customer->forceFill([
            'buyer_password' => $validated['password'],
            'buyer_login_enabled' => true,
            'buyer_login_enabled_at' => $this->customer->buyer_login_enabled_at ?? now(),
        ])->save();

        $this->customer->refresh();

        $audit->logModel(
            $wasEnabled ? 'buyer_login.reset' : 'buyer_login.create',
            $this->customer,
            before: ['buyer_login_enabled' => $wasEnabled],
            after: [
                'buyer_login_enabled' => true,
                'buyer_username' => $this->customer->customer_code,
            ],
        );

        $this->showBuyerLoginModal = false;
        $this->buyerLoginForm = [
            'password' => '',
            'password_confirmation' => '',
        ];
        $this->flash = $wasEnabled
            ? 'Buyer password updated. Share the new password with the customer.'
            : 'Customer login created. Share code '.$this->customer->customer_code.' and the password for /buyer.';
    }

    #[On('customer-graded')]
    public function refreshGrade(): void
    {
        $this->customer->refresh()->load('grade');
    }

    public function submitCreditChange(ApprovalService $approvals, GradeService $grades, AuditService $audit): void
    {
        $this->authorize('update', $this->customer);
        if (($this->creditForm['payment_term_id'] ?? null) === '') {
            $this->creditForm['payment_term_id'] = null;
        }
        $validated = Validator::make($this->creditForm, (new RequestCreditChangeRequest)->rules())->validate();
        if (($validated['payment_term_id'] ?? '') === '') {
            $validated['payment_term_id'] = null;
        }

        $this->customer->loadMissing('grade');
        $grade = $this->customer->grade;
        $limitIncrease = (float) $validated['credit_limit'] > (float) $this->customer->credit_limit + 0.0001;
        $periodAllowed = $grade && $grades->creditPeriodIsAllowed(
            $grade,
            (int) $this->customer->credit_period_days,
            (int) $validated['credit_period_days'],
        );

        if (! $limitIncrease && $periodAllowed) {
            $before = [
                'credit_limit' => (float) $this->customer->credit_limit,
                'credit_period_days' => (int) $this->customer->credit_period_days,
            ];
            $this->customer->update([
                'credit_limit' => $validated['credit_limit'],
                'credit_period_days' => $validated['credit_period_days'],
                'payment_term_id' => $validated['payment_term_id'] ?? $this->customer->payment_term_id,
            ]);
            $audit->logModel('customer.credit_auto_approved', $this->customer, $before, [
                'credit_limit' => (float) $this->customer->credit_limit,
                'credit_period_days' => (int) $this->customer->credit_period_days,
                'note' => 'Auto-approved (Grade '.$grade->code.' rule)',
            ]);
            $this->flash = 'Credit period updated. Auto-approved (Grade '.$grade->code.' rule).';
            $this->showCreditModal = false;

            return;
        }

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
        $this->openProductRate(null);
    }

    public function openProductRate(?int $productId = null): void
    {
        $this->authorize('update', $this->customer);
        $product = $productId ? Product::query()->find($productId) : null;
        $current = $product
            ? $this->customer->prices()
                ->where('product_id', $product->id)
                ->where('status', CustomerPriceStatus::ACTIVE)
                ->latest('id')
                ->first()
            : null;
        $this->rateForm = [
            'product_id' => $product?->id,
            'special_rate' => $current?->special_rate ?? $product?->standard_price,
            'valid_from' => now()->toDateString(),
            'valid_to' => null,
        ];
        $this->showRateModal = true;
    }

    public function setPriceMode(string $mode): void
    {
        $this->authorize('update', $this->customer);
        abort_unless(in_array($mode, ['master', 'master_custom', 'custom'], true), 422);
        $before = $this->customer->price_mode ?: 'master';
        if ($before === $mode) {
            return;
        }
        $this->customer->forceFill(['price_mode' => $mode])->save();
        app(AuditService::class)->log(
            'customer.price_mode',
            $this->customer->getMorphClass(),
            $this->customer->id,
            ['price_mode' => $before],
            ['price_mode' => $mode],
            auth()->id(),
            module: 'CRM',
            entityLabel: $this->customer->customer_code,
        );
    }

    public function submitSpecialRate(ApprovalService $approvals): void
    {
        $this->authorize('update', $this->customer);
        $validated = Validator::make($this->rateForm, (new StoreSpecialRateRequest)->rules())->validate();

        $product = Product::findOrFail($validated['product_id']);
        $current = app(PricingService::class)->effectivePrice($this->customer, $product);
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
                'current_rate' => $current['effective_price'],
                'product_name' => $product->name,
                'item_code' => $product->item_code,
                'customer_name' => $this->customer->name,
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

    public function render(ReceivablesService $receivables, CreditService $credit)
    {
        $prices = collect();
        $rateByProduct = collect();
        $priceCounts = ['all' => 0, 'priced' => 0, 'attention' => 0, 'custom' => 0];
        $priceCategories = collect();
        $visits = collect();
        $audits = collect();
        $orders = collect();
        $invoices = collect();
        $payments = collect();
        $ledger = [];
        $overviewOrders = collect();
        $activity = collect();
        $creditSnapshot = [
            'outstanding' => 0.0,
            'available_credit' => 0.0,
            'credit_limit' => (float) $this->customer->credit_limit,
            'overdue_days' => 0,
            'invoice_outstanding' => 0.0,
            'open_order_total' => 0.0,
        ];
        $openOrderCount = 0;
        $lastOrderAt = null;
        $trend = [
            'labels' => [],
            'booked' => [],
            'collected' => [],
        ];
        $ageing = [
            'labels' => ['0–15', '16–30', '31–60', '60+'],
            'values' => [0.0, 0.0, 0.0, 0.0],
        ];
        $creditUtil = [
            'used' => 0.0,
            'available' => 0.0,
            'pct' => 0.0,
        ];
        $totals = [
            'booked_6m' => 0.0,
            'collected_6m' => 0.0,
            'visit_count' => 0,
        ];

        if ($this->tab === 'overview') {
            $creditSnapshot = $credit->outstanding($this->customer);
            $openOrderCount = $this->customer->salesOrders()
                ->whereNotIn('status', [
                    SalesOrderStatus::CANCELLED,
                    SalesOrderStatus::CLOSED,
                    SalesOrderStatus::INVOICED,
                ])
                ->count();
            $lastOrderAt = $this->customer->salesOrders()->max('order_date');
            $overviewOrders = $this->customer->salesOrders()
                ->with('owner')
                ->latest('order_date')
                ->limit(6)
                ->get();

            $months = collect(range(5, 0))->map(fn (int $i) => now()->startOfMonth()->subMonths($i));
            $trend['labels'] = $months->map(fn (Carbon $m) => $m->format('M'))->all();
            $trend['booked'] = $months->map(function (Carbon $month) {
                return round((float) $this->customer->salesOrders()
                    ->where('status', '!=', SalesOrderStatus::CANCELLED)
                    ->whereDate('order_date', '>=', $month->toDateString())
                    ->whereDate('order_date', '<=', $month->copy()->endOfMonth()->toDateString())
                    ->sum('grand_total'), 2);
            })->all();
            $trend['collected'] = $months->map(function (Carbon $month) {
                return round((float) $this->customer->paymentReceipts()
                    ->where('status', PaymentReceiptStatus::CLEARED)
                    ->whereDate('receipt_date', '>=', $month->toDateString())
                    ->whereDate('receipt_date', '<=', $month->copy()->endOfMonth()->toDateString())
                    ->sum('amount'), 2);
            })->all();

            $totals['booked_6m'] = round(array_sum($trend['booked']), 2);
            $totals['collected_6m'] = round(array_sum($trend['collected']), 2);
            $totals['visit_count'] = $this->customer->visits()
                ->where('visit_date', '>=', now()->subMonths(6))
                ->count();

            $used = max(0, (float) ($creditSnapshot['outstanding'] ?? 0));
            $available = max(0, (float) ($creditSnapshot['available_credit'] ?? 0));
            $limit = max(0.01, (float) ($creditSnapshot['credit_limit'] ?? $this->customer->credit_limit));
            $creditUtil = [
                'used' => $used,
                'available' => $available,
                'pct' => round(min(100, ($used / $limit) * 100), 1),
            ];

            $ageingRow = $receivables->ageing('customer')
                ->firstWhere('customer_id', $this->customer->id);
            if ($ageingRow) {
                $ageing['values'] = [
                    (float) $ageingRow['b0_15'],
                    (float) $ageingRow['b16_30'],
                    (float) $ageingRow['b31_60'],
                    (float) $ageingRow['b60'],
                ];
            }

            $visitActivity = $this->customer->visits()
                ->with('by')
                ->latest('visit_date')
                ->limit(4)
                ->get()
                ->map(fn ($visit) => [
                    'tone' => 'green',
                    'title' => 'Visit logged',
                    'meta' => trim(($visit->by?->name ?? 'Agent').' · '.($visit->visit_type?->value ?? 'VISIT').' · '.($visit->visit_date?->timezone('Asia/Kolkata')->format('d M Y') ?? '')),
                    'at' => $visit->visit_date,
                ]);

            $orderActivity = $this->customer->salesOrders()
                ->latest('created_at')
                ->limit(3)
                ->get()
                ->map(fn ($order) => [
                    'tone' => $order->status === SalesOrderStatus::PENDING_APPROVAL ? 'amber' : 'green',
                    'title' => 'Order '.$order->so_number,
                    'meta' => ($order->status?->value ?? 'ORDER').' · '.format_inr($order->grand_total),
                    'at' => $order->created_at,
                ]);

            $paymentActivity = $this->customer->paymentReceipts()
                ->latest('receipt_date')
                ->limit(3)
                ->get()
                ->map(fn ($receipt) => [
                    'tone' => 'green',
                    'title' => 'Payment '.$receipt->receipt_number,
                    'meta' => format_inr($receipt->amount).' · '.($receipt->mode?->value ?? 'RECEIPT'),
                    'at' => $receipt->receipt_date ?? $receipt->created_at,
                ]);

            $activity = $visitActivity
                ->concat($orderActivity)
                ->concat($paymentActivity)
                ->sortByDesc(fn ($row) => $row['at']?->timestamp ?? 0)
                ->take(6)
                ->values();
        }

        if ($this->tab === 'prices') {
            $customIds = $this->customer->prices()
                ->where('status', CustomerPriceStatus::ACTIVE)
                ->pluck('product_id');
            $base = Product::query()
                ->where('is_active', true)
                ->when($this->priceCategory !== '', fn ($q) => $q->where('category_id', $this->priceCategory))
                ->when($this->priceSearch !== '', function ($q) {
                    $term = '%'.$this->priceSearch.'%';
                    $q->where(function ($inner) use ($term) {
                        $inner->where('name', 'like', $term)->orWhere('item_code', 'like', $term);
                    });
                });
            $allCount = (clone $base)->count();
            $pricedCount = (clone $base)->where('standard_price', '>', 0)->count();
            $priceCounts = [
                'all' => $allCount,
                'priced' => $pricedCount,
                'attention' => $allCount - $pricedCount,
                'custom' => $customIds->isEmpty() ? 0 : (clone $base)->whereIn('id', $customIds)->count(),
            ];
            $prices = (clone $base)
                ->with('category')
                ->when($this->priceFilter === 'priced', fn ($q) => $q->where('standard_price', '>', 0))
                ->when($this->priceFilter === 'attention', fn ($q) => $q->where(function ($inner) {
                    $inner->whereNull('standard_price')->orWhere('standard_price', '<=', 0);
                }))
                ->when($this->priceFilter === 'custom', function ($q) use ($customIds) {
                    $customIds->isEmpty() ? $q->whereRaw('0 = 1') : $q->whereIn('id', $customIds);
                })
                ->orderBy('name')
                ->paginate(9);
            $rateByProduct = CustomerPrice::query()
                ->where('customer_id', $this->customer->id)
                ->whereIn('product_id', $prices->pluck('id'))
                ->latest('id')
                ->get()
                ->groupBy('product_id')
                ->map(fn ($rows) => [
                    'active' => $rows->first(fn ($row) => $row->status === CustomerPriceStatus::ACTIVE),
                    'pending' => $rows->first(fn ($row) => $row->status === CustomerPriceStatus::PENDING),
                ]);
            $priceCategories = Category::query()
                ->withCount(['products as products_count' => fn ($q) => $q->where('is_active', true)])
                ->orderBy('name')
                ->get();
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

        $statusTone = match ($this->customer->status) {
            CustomerStatus::ACTIVE => 'active',
            CustomerStatus::ON_HOLD => 'hold',
            CustomerStatus::BLACKLISTED => 'blacklist',
            default => 'all',
        };

        $statusLabel = match ($this->customer->status) {
            CustomerStatus::ACTIVE => 'Active',
            CustomerStatus::ON_HOLD => 'On hold',
            CustomerStatus::BLACKLISTED => 'Blacklisted',
            default => $this->customer->status?->value ?? '—',
        };

        return view('livewire.crm.customer-360', [
            'prices' => $prices,
            'rateByProduct' => $rateByProduct ?? collect(),
            'priceCounts' => $priceCounts ?? ['all' => 0, 'priced' => 0, 'attention' => 0, 'custom' => 0],
            'priceCategories' => $priceCategories ?? collect(),
            'visits' => $visits,
            'audits' => $audits,
            'orders' => $orders,
            'invoices' => $invoices,
            'payments' => $payments,
            'ledger' => $ledger,
            'overviewOrders' => $overviewOrders,
            'activity' => $activity,
            'creditSnapshot' => $creditSnapshot,
            'openOrderCount' => $openOrderCount,
            'lastOrderAt' => $lastOrderAt,
            'trend' => $trend,
            'ageing' => $ageing,
            'creditUtil' => $creditUtil,
            'totals' => $totals,
            'statusTone' => $statusTone,
            'statusLabel' => $statusLabel,
            'terms' => PaymentTerm::orderBy('label')->get(),
            'creditWaiting' => ApprovalRequest::query()
                ->where('type', ApprovalType::CREDIT_PERIOD)
                ->where('entity_type', $this->customer->getMorphClass())
                ->where('entity_id', $this->customer->id)
                ->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2])
                ->latest()
                ->get(),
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

    /**
     * @return list<string>
     */
    private function allowedTabs(): array
    {
        return [
            'overview',
            'profile',
            'commercial',
            'prices',
            'orders',
            'invoices',
            'samples',
            'payments',
            'ledger',
            'visits',
            'documents',
            'audit',
        ];
    }
}

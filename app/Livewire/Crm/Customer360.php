<?php

namespace App\Livewire\Crm;

use App\Enums\ApprovalStatus;
use App\Enums\ApprovalType;
use App\Enums\CustomerStatus;
use App\Enums\PaymentReceiptStatus;
use App\Enums\SalesOrderStatus;
use App\Http\Requests\Crm\RequestCreditChangeRequest;
use App\Http\Requests\Crm\StoreBuyerLoginRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\PaymentTerm;
use App\Services\ApprovalService;
use App\Services\AuditService;
use App\Services\CreditService;
use App\Services\CrmCustomerService;
use App\Services\GradeService;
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

    public bool $showBuyerLoginModal = false;

    public array $creditForm = [];

    public array $buyerLoginForm = [
        'password' => '',
        'password_confirmation' => '',
    ];

    public string $flash = '';

    public function mount(Customer $customer): void
    {
        $this->authorize('view', $customer);
        $this->customer = $customer->loadMissing(['owner', 'paymentTerm', 'grade']);
        $this->workspace = $customer->in_main_book ? 'CONTROL' : 'CRM';
        $this->creditForm = [
            'credit_limit' => $this->customer->credit_limit,
            'credit_period_days' => $this->customer->credit_period_days,
            'payment_term_id' => $this->customer->payment_term_id,
            'note' => '',
        ];

        if (! in_array($this->tab, $this->allowedTabs(), true)) {
            $this->tab = 'overview';
        }
    }

    public function transfer(CrmCustomerService $crm): void
    {
        $this->authorize('create', Customer::class);
        abort_if($this->customer->in_main_book, 422);

        $request = $crm->requestTransfer(auth()->user(), $this->customer);
        $this->flash = 'Request sent to L1 (approval #'.$request->id.'). They land in Control → Customers once it is approved.';
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, $this->allowedTabs(), true)) {
            $tab = 'overview';
        }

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
            'transferPending' => ! $this->customer->in_main_book && ApprovalRequest::query()
                ->where('type', ApprovalType::NEW_CUSTOMER)
                ->where('entity_type', $this->customer->getMorphClass())
                ->where('entity_id', $this->customer->id)
                ->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2])
                ->exists(),
            'terms' => PaymentTerm::orderBy('label')->get(),
            'creditWaiting' => ApprovalRequest::query()
                ->where('type', ApprovalType::CREDIT_PERIOD)
                ->where('entity_type', $this->customer->getMorphClass())
                ->where('entity_id', $this->customer->id)
                ->whereIn('status', [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2])
                ->latest()
                ->get(),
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

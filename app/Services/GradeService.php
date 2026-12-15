<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentReceiptStatus;
use App\Models\Customer;
use App\Models\CustomerGrade;
use App\Models\Invoice;
use App\Models\PaymentReceipt;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GradeService
{
    public function __construct(private readonly AuditService $audit) {}

    public function recalculate(): int
    {
        $grades = CustomerGrade::query()->where('is_active', true)->orderBy('rank')->get();
        if ($grades->isEmpty()) {
            return 0;
        }

        $fallback = $grades->sortByDesc('rank')->first();
        $updated = 0;

        Customer::query()
            ->where('grade_locked', false)
            ->orderBy('id')
            ->chunkById(100, function ($customers) use ($grades, $fallback, &$updated) {
                foreach ($customers as $customer) {
                    $metrics = $this->metrics($customer);
                    $match = $grades->first(fn (CustomerGrade $grade) => $this->matches($grade, $metrics)) ?? $fallback;

                    if ((int) $customer->grade_id === (int) $match->id) {
                        continue;
                    }

                    $this->writeGrade(
                        $customer,
                        $match,
                        null,
                        'Recalculated from the last 12 months.',
                        false,
                        'customer.grade_recalculated',
                    );
                    $updated++;
                }
            });

        return $updated;
    }

    public function suggest(Customer $customer): ?CustomerGrade
    {
        $grades = CustomerGrade::query()->where('is_active', true)->orderBy('rank')->get();
        if ($grades->isEmpty()) {
            return null;
        }

        $fallback = $grades->sortByDesc('rank')->first();
        $metrics = $this->metrics($customer);

        return $grades->first(fn (CustomerGrade $grade) => $this->matches($grade, $metrics)) ?? $fallback;
    }

    public function saveManual(Customer $customer, CustomerGrade $grade, User $by, string $reason, bool $locked): Customer
    {
        return $this->writeGrade($customer, $grade, $by, $reason, $locked, 'customer.grade');
    }

    public function unlockAndRecalculate(Customer $customer, User $by, string $reason): Customer
    {
        $customer->grade_locked = false;
        $match = $this->suggest($customer);
        if (! $match) {
            return $customer;
        }

        return $this->writeGrade($customer, $match, $by, $reason, false, 'customer.grade');
    }

    public static function defaultGradeId(): ?int
    {
        return CustomerGrade::query()->where('is_active', true)->where('code', 'C')->value('id')
            ?? CustomerGrade::query()->where('is_active', true)->orderByDesc('rank')->value('id');
    }

    /**
     * @param  list<array{below_floor?:bool,floor_price?:float|int|string,rate?:float|int|string}>  $violations
     */
    public function priceBreachIsAllowed(CustomerGrade $grade, array $violations): bool
    {
        if ($violations === []) {
            return true;
        }
        if ($grade->auto_approve_price_variance_pct === null) {
            return false;
        }

        $allow = (float) $grade->auto_approve_price_variance_pct;
        foreach ($violations as $violation) {
            if (empty($violation['below_floor'])) {
                return false;
            }
            $floor = (float) ($violation['floor_price'] ?? 0);
            if ($floor <= 0) {
                return false;
            }
            $pct = (($floor - (float) $violation['rate']) / $floor) * 100;
            if ($pct > $allow + 0.0001) {
                return false;
            }
        }

        return true;
    }

    public function creditBreachIsAllowed(CustomerGrade $grade, float $limit, float $projected): bool
    {
        if ($projected <= $limit + 0.0001) {
            return true;
        }
        if ($grade->auto_approve_credit_breach_pct === null || $limit <= 0) {
            return false;
        }

        $pct = (($projected - $limit) / $limit) * 100;

        return $pct <= (float) $grade->auto_approve_credit_breach_pct + 0.0001;
    }

    public function creditPeriodIsAllowed(CustomerGrade $grade, int $currentDays, int $requestedDays): bool
    {
        if ($grade->auto_approve_credit_period_days === null) {
            return false;
        }

        return ($requestedDays - $currentDays) <= (int) $grade->auto_approve_credit_period_days;
    }

    /**
     * @return array{billed:float,delay:float,bounces:int,overdue_pct:float}
     */
    public function metrics(Customer $customer): array
    {
        $since = now()->subMonths(12)->toDateString();

        $invoices = Invoice::query()
            ->where('customer_id', $customer->id)
            ->whereDate('invoice_date', '>=', $since)
            ->where('status', '!=', InvoiceStatus::CANCELLED)
            ->get();

        $billed = (float) $invoices->sum('grand_total');
        $overdueValue = 0.0;
        $delays = [];

        foreach ($invoices as $invoice) {
            if ($invoice->due_date && $invoice->due_date->lt(now()->startOfDay()) && $invoice->balance > 0) {
                $overdueValue += $invoice->balance;
            }

            $paidOn = DB::table('payment_allocations')
                ->join('payment_receipts', 'payment_receipts.id', '=', 'payment_allocations.receipt_id')
                ->where('payment_allocations.invoice_id', $invoice->id)
                ->where('payment_receipts.status', PaymentReceiptStatus::CLEARED->value)
                ->whereNull('payment_allocations.deleted_at')
                ->whereNull('payment_receipts.deleted_at')
                ->max('payment_receipts.receipt_date');

            if ($paidOn && $invoice->due_date) {
                $paid = Carbon::parse($paidOn)->startOfDay();
                $due = $invoice->due_date->copy()->startOfDay();
                $delays[] = max(0, $due->diffInDays($paid, false));
            }
        }

        $bounces = PaymentReceipt::query()
            ->where('customer_id', $customer->id)
            ->where('status', PaymentReceiptStatus::BOUNCED)
            ->whereDate('receipt_date', '>=', $since)
            ->count();

        return [
            'billed' => round($billed, 2),
            'delay' => $delays === [] ? 0.0 : round(array_sum($delays) / count($delays), 1),
            'bounces' => $bounces,
            'overdue_pct' => $billed > 0 ? round(($overdueValue / $billed) * 100, 2) : 0.0,
        ];
    }

    /**
     * @param  array{billed:float,delay:float,bounces:int,overdue_pct:float}  $metrics
     */
    private function matches(CustomerGrade $grade, array $metrics): bool
    {
        $min = $grade->sales_min !== null ? (float) $grade->sales_min : 0.0;
        if ($metrics['billed'] < $min) {
            return false;
        }

        if ($grade->sales_max !== null && $metrics['billed'] > (float) $grade->sales_max) {
            return false;
        }

        if ($grade->max_avg_payment_delay_days !== null && $metrics['delay'] > (int) $grade->max_avg_payment_delay_days) {
            return false;
        }

        if ($grade->max_cheque_bounces !== null && $metrics['bounces'] > (int) $grade->max_cheque_bounces) {
            return false;
        }

        if ($grade->max_overdue_percent !== null && $metrics['overdue_pct'] > (float) $grade->max_overdue_percent) {
            return false;
        }

        return true;
    }

    private function writeGrade(Customer $customer, CustomerGrade $grade, ?User $by, string $reason, bool $locked, string $action): Customer
    {
        $customer->loadMissing('grade');
        $before = [
            'grade' => $customer->grade?->code,
            'grade_locked' => (bool) $customer->grade_locked,
            'reason' => $customer->grade_reason,
        ];

        $customer->forceFill([
            'grade_id' => $grade->id,
            'grade_locked' => $locked,
            'grade_set_by_id' => $by?->id,
            'grade_set_at' => now(),
            'grade_reason' => $reason,
        ])->save();

        $customer->unsetRelation('grade');
        $customer->load('grade');

        $this->audit->log(
            action: $action,
            entityType: $customer->getMorphClass(),
            entityId: $customer->id,
            before: $before,
            after: [
                'grade' => $grade->code,
                'grade_locked' => $locked,
                'reason' => $reason,
            ],
            userId: $by?->id,
            module: 'CRM',
            entityLabel: $customer->customer_code ?: $customer->name,
        );

        return $customer;
    }
}

<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentReceiptStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\UserType;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PaymentAllocation;
use App\Models\SalesOrder;
use App\Models\Target;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PerformanceService
{
    /**
     * Booked = SUM sales_orders.grand_total (not DRAFT/CANCELLED, owner = user, order_date in month).
     */
    public function booked(User $user, Carbon $month): float
    {
        [$start, $end] = $this->monthBounds($month);

        return round((float) SalesOrder::query()
            ->where('owner_id', $user->id)
            ->whereNotIn('status', [SalesOrderStatus::DRAFT, SalesOrderStatus::CANCELLED])
            ->whereBetween('order_date', [$start, $end])
            ->sum('grand_total'), 2);
    }

    /**
     * Collected = SUM payment_allocations where receipt CLEARED in month AND invoice.customer.owner_id = user.
     */
    public function collected(User $user, Carbon $month): float
    {
        [$start, $end] = $this->monthBounds($month);

        return round((float) PaymentAllocation::query()
            ->whereNotNull('invoice_id')
            ->whereHas('receipt', fn ($q) => $q
                ->where('status', PaymentReceiptStatus::CLEARED)
                ->whereBetween('receipt_date', [$start, $end]))
            ->whereHas('invoice.customer', fn ($q) => $q->where('owner_id', $user->id))
            ->sum('amount'), 2);
    }

    /**
     * Billed = SUM invoices.grand_total for owned customers, invoice_date in month.
     */
    public function billed(User $user, Carbon $month): float
    {
        [$start, $end] = $this->monthBounds($month);

        return round((float) Invoice::query()
            ->whereHas('customer', fn ($q) => $q->where('owner_id', $user->id))
            ->whereBetween('invoice_date', [$start, $end])
            ->sum('grand_total'), 2);
    }

    public function newCustomers(User $user, Carbon $month): int
    {
        [$start, $end] = $this->monthBounds($month);

        return (int) Customer::query()
            ->where('owner_id', $user->id)
            ->whereBetween('created_at', [$start.' 00:00:00', $end.' 23:59:59'])
            ->count();
    }

    public function visitsLogged(User $user, Carbon $month): int
    {
        [$start, $end] = $this->monthBounds($month);

        return (int) Visit::query()
            ->where('by_id', $user->id)
            ->whereBetween('visit_date', [$start.' 00:00:00', $end.' 23:59:59'])
            ->count();
    }

    public function ordersConverted(User $user, Carbon $month): int
    {
        [$start, $end] = $this->monthBounds($month);

        return (int) SalesOrder::query()
            ->where('owner_id', $user->id)
            ->whereNotIn('status', [SalesOrderStatus::DRAFT, SalesOrderStatus::CANCELLED])
            ->whereBetween('order_date', [$start, $end])
            ->count();
    }

    public function conversionRate(User $user, Carbon $month): float
    {
        $visits = $this->visitsLogged($user, $month);
        if ($visits === 0) {
            return 0.0;
        }

        return round(($this->ordersConverted($user, $month) / $visits) * 100, 1);
    }

    /**
     * Working days left in month (Mon–Sat), including today when applicable.
     */
    public function workingDaysRemaining(?Carbon $on = null): int
    {
        $on = ($on ?? now())->copy()->startOfDay();
        $end = $on->copy()->endOfMonth()->startOfDay();

        return max(1, app(HrCalendarService::class)->workingDays($on, $end));
    }

    public function workingDaysInMonth(Carbon $month): int
    {
        return max(1, app(HrCalendarService::class)->workingDays(
            $month->copy()->startOfMonth(),
            $month->copy()->endOfMonth()
        ));
    }

    /**
     * Month target progress for an in-house salesperson (portal + board rings).
     *
     * @return array<string, mixed>|null
     */
    public function monthProgress(User $user, ?Carbon $on = null): ?array
    {
        if (! in_array($user->user_type, [UserType::IN_HOUSE_SALES, UserType::AGENT], true)) {
            return null;
        }

        return $this->buildProgress($user, $on ?? now(), withTargets: true);
    }

    /**
     * Full person card payload (in-house with rings, agents without).
     *
     * @return array<string, mixed>
     */
    public function personCard(User $user, ?Carbon $on = null): array
    {
        $on = $on ?? now();
        $isAgent = $user->user_type === UserType::AGENT;
        $progress = $this->buildProgress($user, $on, withTargets: true);

        return array_merge($progress, [
            'user_id' => $user->id,
            'name' => $user->name,
            'user_type' => $user->user_type?->value,
            'is_agent' => $isAgent,
            'agency_name' => $user->agency_name,
            'territory' => $user->territory,
            'book_size' => (int) Customer::query()->where('owner_id', $user->id)->count(),
            'billed_actual' => $this->billed($user, $on),
            'new_customers' => $this->newCustomers($user, $on),
            'visits_logged' => $this->visitsLogged($user, $on),
            'orders_converted' => $this->ordersConverted($user, $on),
            'conversion_rate' => $this->conversionRate($user, $on),
            'sparkline' => $this->momSparkline($user, 6, $on),
        ]);
    }

    /**
     * Leaderboard ranked by COLLECTED (deliberate).
     *
     * @return list<array<string, mixed>>
     */
    public function leaderboard(?Carbon $on = null, bool $includeAgents = false): array
    {
        $on = $on ?? now();
        $users = $this->salespeople($includeAgents);
        $cards = $users->map(fn (User $u) => $this->personCard($u, $on))
            ->sortByDesc('collected_actual')
            ->values();

        return $cards->map(function (array $card, int $i) {
            $card['rank'] = $i + 1;

            return $card;
        })->all();
    }

    /**
     * MoM sparkline series (oldest → newest).
     *
     * @return array{labels:list<string>,booked:list<float>,collected:list<float>}
     */
    public function momSparkline(User $user, int $months = 6, ?Carbon $ending = null): array
    {
        $ending = ($ending ?? now())->copy()->startOfMonth();
        $labels = [];
        $booked = [];
        $collected = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $m = $ending->copy()->subMonths($i);
            $labels[] = $m->format('M');
            $booked[] = $this->booked($user, $m);
            $collected[] = $this->collected($user, $m);
        }

        return compact('labels', 'booked', 'collected');
    }

    /**
     * @return Collection<int, User>
     */
    public function inHouseSalespeople(): Collection
    {
        return User::query()
            ->where('user_type', UserType::IN_HOUSE_SALES)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    public function salespeople(bool $includeAgents = false): Collection
    {
        $types = [UserType::IN_HOUSE_SALES];
        if ($includeAgents) {
            $types[] = UserType::AGENT;
        }

        return User::query()
            ->whereIn('user_type', $types)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * Grid rows for set-targets UI.
     *
     * @return list<array{user_id:int,name:string,booked_target:float,collected_target:float}>
     */
    public function targetsGrid(int $month, int $year): array
    {
        $targets = Target::query()
            ->where('month', $month)
            ->where('year', $year)
            ->get()
            ->keyBy('user_id');

        return $this->inHouseSalespeople()->map(function (User $user) use ($targets) {
            $t = $targets->get($user->id);

            return [
                'user_id' => $user->id,
                'name' => $user->name,
                'booked_target' => $t ? (float) $t->booked_target : 0.0,
                'collected_target' => $t ? (float) $t->collected_target : 0.0,
            ];
        })->values()->all();
    }

    /**
     * @param  list<array{user_id:int,booked_target:float|string,collected_target:float|string}>  $rows
     */
    public function upsertTargets(array $rows, int $month, int $year, User $setBy): void
    {
        DB::transaction(function () use ($rows, $month, $year, $setBy) {
            foreach ($rows as $row) {
                $userId = (int) $row['user_id'];
                $booked = round((float) $row['booked_target'], 2);
                $collected = round((float) $row['collected_target'], 2);

                if ($booked <= 0 && $collected <= 0) {
                    Target::query()
                        ->where('user_id', $userId)
                        ->where('month', $month)
                        ->where('year', $year)
                        ->delete();

                    continue;
                }

                $target = Target::withTrashed()->firstOrNew([
                    'user_id' => $userId,
                    'month' => $month,
                    'year' => $year,
                ]);

                if ($target->trashed()) {
                    $target->restore();
                }

                $target->fill([
                    'booked_target' => $booked,
                    'collected_target' => $collected,
                    'set_by_id' => $setBy->id,
                ])->save();
            }
        });
    }

    public function copyLastMonth(int $month, int $year, User $setBy): int
    {
        $prev = Carbon::create($year, $month, 1)->subMonth();
        $source = Target::query()
            ->where('month', $prev->month)
            ->where('year', $prev->year)
            ->get();

        if ($source->isEmpty()) {
            return 0;
        }

        $rows = $source->map(fn (Target $t) => [
            'user_id' => $t->user_id,
            'booked_target' => (float) $t->booked_target,
            'collected_target' => (float) $t->collected_target,
        ])->all();

        $this->upsertTargets($rows, $month, $year, $setBy);

        return count($rows);
    }

    public function applyPercent(int $month, int $year, float $percent, User $setBy): int
    {
        $factor = 1 + ($percent / 100);
        $rows = $this->targetsGrid($month, $year);
        $updated = [];

        foreach ($rows as $row) {
            if ($row['booked_target'] <= 0 && $row['collected_target'] <= 0) {
                continue;
            }
            $updated[] = [
                'user_id' => $row['user_id'],
                'booked_target' => round($row['booked_target'] * $factor, 2),
                'collected_target' => round($row['collected_target'] * $factor, 2),
            ];
        }

        if ($updated === []) {
            return 0;
        }

        $this->upsertTargets($updated, $month, $year, $setBy);

        return count($updated);
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildProgress(User $user, Carbon $on, bool $withTargets): array
    {
        $month = (int) $on->month;
        $year = (int) $on->year;
        $bookedActual = $this->booked($user, $on);
        $collectedActual = $this->collected($user, $on);
        $workingDaysLeft = $this->runRateDenominator($on);

        $daysInMonth = (int) $on->daysInMonth;
        $daysElapsed = max(1, min($daysInMonth, (int) $on->day));
        $daysRemaining = max(1, $daysInMonth - (int) $on->day + 1);

        $bookedTarget = 0.0;
        $collectedTarget = 0.0;
        $hasTarget = false;

        if ($withTargets) {
            $target = Target::query()
                ->where('user_id', $user->id)
                ->where('month', $month)
                ->where('year', $year)
                ->first();

            if ($target) {
                $hasTarget = true;
                $bookedTarget = (float) $target->booked_target;
                $collectedTarget = (float) $target->collected_target;
            }
        }

        $bookedGap = max(0, $bookedTarget - $bookedActual);
        $collectedGap = max(0, $collectedTarget - $collectedActual);
        $bookedPct = $bookedTarget > 0 ? round(($bookedActual / $bookedTarget) * 100, 1) : 0.0;
        $collectedPct = $collectedTarget > 0 ? round(($collectedActual / $collectedTarget) * 100, 1) : 0.0;

        return [
            'has_target' => $hasTarget,
            'month' => $month,
            'year' => $year,
            'booked_target' => $bookedTarget,
            'collected_target' => $collectedTarget,
            'booked_actual' => $bookedActual,
            'collected_actual' => $collectedActual,
            'booked_gap' => round($bookedGap, 2),
            'collected_gap' => round($collectedGap, 2),
            'booked_pct' => $bookedPct,
            'collected_pct' => $collectedPct,
            'booked_ring_pct' => min(100, $bookedPct),
            'collected_ring_pct' => min(100, $collectedPct),
            'booked_over' => $bookedPct > 100,
            'collected_over' => $collectedPct > 100,
            'days_in_month' => $daysInMonth,
            'days_elapsed' => $daysElapsed,
            'days_remaining' => $daysRemaining,
            'working_days_remaining' => $workingDaysLeft,
            'working_days_in_month' => $this->workingDaysInMonth($on),
            'booked_run_rate_needed' => $hasTarget ? round($bookedGap / $workingDaysLeft, 2) : 0.0,
            'collected_run_rate_needed' => $hasTarget ? round($collectedGap / $workingDaysLeft, 2) : 0.0,
        ];
    }

    /**
     * Working-day denominator for run-rate (Mon–Sat).
     */
    protected function runRateDenominator(Carbon $on): int
    {
        $now = now()->startOfDay();
        $monthStart = $on->copy()->startOfMonth();
        $monthEnd = $on->copy()->endOfMonth()->startOfDay();

        if ($monthEnd->lt($now)) {
            return 1;
        }

        if ($monthStart->gt($now)) {
            return $this->workingDaysInMonth($on);
        }

        return $this->workingDaysRemaining($now);
    }

    /**
     * Customer-wise billing and collection for the month. Same receipt rule as collected().
     *
     * @return list<array{name:string,billed:float,collected:float}>
     */
    public function customerBreakdown(User $user, ?Carbon $on = null): array
    {
        $on = $on ?? now();
        [$start, $end] = $this->monthBounds($on);
        $rows = [];

        $customers = Customer::query()->where('owner_id', $user->id)->orderBy('name')->get(['id', 'name']);
        foreach ($customers as $customer) {
            $billed = (float) Invoice::query()
                ->where('customer_id', $customer->id)
                ->where('status', '!=', InvoiceStatus::CANCELLED)
                ->whereBetween('invoice_date', [$start, $end])
                ->sum('grand_total');
            $collected = (float) PaymentAllocation::query()
                ->whereNotNull('invoice_id')
                ->whereHas('receipt', fn ($q) => $q
                    ->where('status', PaymentReceiptStatus::CLEARED)
                    ->whereBetween('receipt_date', [$start, $end]))
                ->whereHas('invoice', fn ($q) => $q->where('customer_id', $customer->id))
                ->sum('amount');
            if ($billed <= 0 && $collected <= 0) {
                continue;
            }
            $rows[] = [
                'name' => $customer->name,
                'billed' => round($billed, 2),
                'collected' => round($collected, 2),
            ];
        }

        return $rows;
    }

    /**
     * @return array{0:string,1:string}
     */
    protected function monthBounds(Carbon $month): array
    {
        return [
            $month->copy()->startOfMonth()->toDateString(),
            $month->copy()->endOfMonth()->toDateString(),
        ];
    }
}

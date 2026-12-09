<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentReceiptStatus;
use App\Models\Customer;
use App\Models\CustomerGrade;
use App\Models\Invoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GradeService
{
    public function recalculate(): int
    {
        $grades = CustomerGrade::query()->where('is_active', true)->orderBy('rank')->get();
        if ($grades->isEmpty()) {
            return 0;
        }

        $fallback = $grades->sortByDesc('rank')->first();
        $updated = 0;

        Customer::query()->orderBy('id')->chunkById(100, function ($customers) use ($grades, $fallback, &$updated) {
            foreach ($customers as $customer) {
                $metrics = $this->metrics($customer);
                $match = $grades->first(fn (CustomerGrade $grade) => $this->matches($grade, $metrics)) ?? $fallback;

                if ((int) $customer->grade_id !== (int) $match->id) {
                    $customer->grade_id = $match->id;
                    $customer->save();
                    $updated++;
                }
            }
        });

        return $updated;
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

        return [
            'billed' => round($billed, 2),
            'delay' => $delays === [] ? 0.0 : round(array_sum($delays) / count($delays), 1),
            'bounces' => 0,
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
}

<?php

namespace App\Services;

use App\Enums\CustomerStatus;
use App\Models\Customer;

class OrderHoldReasons
{
    public function __construct(
        private readonly CreditService $credit,
        private readonly GradeService $grades,
    ) {}

    /**
     * @return list<string>
     */
    public function reasons(Customer $customer, float $orderTotal): array
    {
        $reasons = [];
        $snapshot = $this->credit->outstanding($customer);
        $projected = $snapshot['outstanding'] + $orderTotal;

        if ($orderTotal > 0 && $projected > $snapshot['credit_limit'] + 0.0001) {
            $reasons[] = 'Credit limit: this order takes the balance to '.format_inr($projected).', above the limit of '.format_inr($snapshot['credit_limit']).'.';
        }
        if ($snapshot['overdue_days'] > 0) {
            $reasons[] = 'Overdue: the oldest open invoice is '.$snapshot['overdue_days'].' days past due.';
        }

        $customer->loadMissing('grade');
        $grade = $customer->grade;
        if ($grade && $grade->max_overdue_percent !== null) {
            $percent = $this->grades->metrics($customer)['overdue_pct'];
            if ($percent > (float) $grade->max_overdue_percent) {
                $reasons[] = 'Grade rule: '.$grade->label.' allows overdue up to '.$grade->max_overdue_percent.'% and this customer is at '.$percent.'%.';
            }
        }
        if ($customer->status === CustomerStatus::BLACKLISTED) {
            $reasons[] = 'This customer is blacklisted, so a new order is blocked.';
        }
        if ($customer->status === CustomerStatus::ON_HOLD) {
            $reasons[] = 'This customer is on hold, so a new order is blocked.';
        }

        return $reasons;
    }
}

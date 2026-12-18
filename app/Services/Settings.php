<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class Settings
{
    public function get(string $key, mixed $default = null): mixed
    {
        $value = Cache::rememberForever($this->cacheKey($key), function () use ($key) {
            $row = Setting::query()->where('key', $key)->first();

            return $row ? $row->value : '__missing__';
        });

        return $value === '__missing__' ? $default : $value;
    }

    public function put(string $key, mixed $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget($this->cacheKey($key));
    }

    /**
     * Cash the proprietor put into the bank. It keeps Bank on the debit side.
     */
    public function openingCapital(string $asOn): float
    {
        $stored = $this->get('opening_capital', []);
        if (! is_array($stored)) {
            return 0.0;
        }
        $from = (string) ($stored['from'] ?? '2026-04-01');
        if ($asOn < $from) {
            return 0.0;
        }

        return round((float) ($stored['amount'] ?? 0), 2);
    }

    public function company(): array
    {
        $stored = $this->get('company_profile', []);

        return array_merge(config('garrisol.company', []), is_array($stored) ? $stored : []);
    }

    /**
     * @return array{levels:int,mode:string,escalation_hours:int,notify_requester:bool,auto_approve_clean:bool}
     */
    public function approval(): array
    {
        $stored = $this->get('approval_chain', []);
        $stored = is_array($stored) ? $stored : [];
        $levels = (int) ($stored['levels'] ?? ((($stored['mode'] ?? '2STEP') === '1STEP') ? 1 : 2));
        $levels = $levels === 1 ? 1 : 2;

        return [
            'levels' => $levels,
            'mode' => $levels === 1 ? '1STEP' : '2STEP',
            'escalation_hours' => (int) ($stored['escalation_hours'] ?? config('garrisol.approval.escalation_hours', 24)),
            'notify_requester' => (bool) ($stored['notify_requester'] ?? true),
            'auto_approve_clean' => (bool) ($stored['auto_approve_clean'] ?? config('garrisol.approval.auto_approve_clean', true)),
        ];
    }

    /**
     * @return array{deadline_hours:int,reminder_hours:int,auto_mark_overdue:bool}
     */
    public function salesVisits(): array
    {
        $stored = $this->get('sales_visits', []);
        $stored = is_array($stored) ? $stored : [];

        return [
            'deadline_hours' => (int) ($stored['deadline_hours'] ?? 48),
            'reminder_hours' => (int) ($stored['reminder_hours'] ?? 6),
            'auto_mark_overdue' => (bool) ($stored['auto_mark_overdue'] ?? true),
        ];
    }

    /**
     * @return array{near_expiry_days:int,slow_moving_days:int,sample_no_trial_days:int,variance_approval_pct:float,picking_rule:string}
     */
    public function inventory(): array
    {
        $stored = $this->get('inventory_rules', []);
        $stored = is_array($stored) ? $stored : [];
        $rule = strtoupper((string) ($stored['picking_rule'] ?? 'FEFO'));

        return [
            'near_expiry_days' => (int) ($stored['near_expiry_days'] ?? 60),
            'slow_moving_days' => (int) ($stored['slow_moving_days'] ?? 90),
            'sample_no_trial_days' => (int) ($stored['sample_no_trial_days'] ?? 7),
            'variance_approval_pct' => (float) ($stored['variance_approval_pct'] ?? config('garrisol.adjustment.variance_pct_threshold', 5)),
            'picking_rule' => $rule === 'FIFO' ? 'FIFO' : 'FEFO',
        ];
    }

    /**
     * @return array{dormant_days:int,ageing_buckets:string,grade_recalc:string}
     */
    public function customers(): array
    {
        $stored = $this->get('customer_rules', []);
        $stored = is_array($stored) ? $stored : [];
        $freq = ($stored['grade_recalc'] ?? 'monthly') === 'quarterly' ? 'quarterly' : 'monthly';

        return [
            'dormant_days' => (int) ($stored['dormant_days'] ?? 90),
            'ageing_buckets' => (string) ($stored['ageing_buckets'] ?? '0-15, 16-30, 31-60, 60+'),
            'grade_recalc' => $freq,
        ];
    }

    /**
     * @return array<string, array<string, bool>>
     */
    public function notifications(): array
    {
        $stored = $this->get('notification_channels', []);

        return is_array($stored) ? $stored : [];
    }

    private function cacheKey(string $key): string
    {
        return 'garrisol.setting.'.$key;
    }
}

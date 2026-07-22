<?php

namespace App\Enums;

enum FollowUpType: string
{
    case VISIT = 'VISIT';
    case BILLING = 'BILLING';
    case ONBOARDING = 'ONBOARDING';

    public function label(): string
    {
        return match ($this) {
            self::VISIT => 'Visit',
            self::BILLING => 'Billing',
            self::ONBOARDING => 'Onboarding',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::VISIT => 'Prospect / negotiating visit chase',
            self::BILLING => 'Payment & collections chase',
            self::ONBOARDING => 'KYC / docs / conversion chase',
        };
    }
}

<?php

namespace App\Policies;

use App\Enums\UserType;
use App\Models\SalesOrder;
use App\Models\User;

class SalesOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('orders.view');
    }

    public function view(User $user, SalesOrder $salesOrder): bool
    {
        return $user->can('orders.view') && $this->canSeeRecord($user, $salesOrder->owner_id);
    }

    public function create(User $user): bool
    {
        return $user->can('orders.create');
    }

    public function update(User $user, SalesOrder $salesOrder): bool
    {
        return $user->can('orders.edit') && $this->ownsOrPrivileged($user, $salesOrder->owner_id, includeAccounts: false);
    }

    public function delete(User $user, SalesOrder $salesOrder): bool
    {
        return $user->can('orders.delete') && $this->ownsOrPrivileged($user, $salesOrder->owner_id, includeAccounts: false);
    }

    private function canSeeRecord(User $user, ?int $ownerId): bool
    {
        if (! in_array($user->user_type, [UserType::AGENT, UserType::IN_HOUSE_SALES], true)) {
            return true;
        }

        return $ownerId !== null && (int) $ownerId === (int) $user->id;
    }

    private function ownsOrPrivileged(User $user, ?int $ownerId, bool $includeAccounts): bool
    {
        $privileged = [UserType::SALES_HEAD];

        if ($includeAccounts) {
            $privileged[] = UserType::ACCOUNTS;
        }

        if (in_array($user->user_type, $privileged, true)) {
            return true;
        }

        return $ownerId !== null && (int) $ownerId === (int) $user->id;
    }
}

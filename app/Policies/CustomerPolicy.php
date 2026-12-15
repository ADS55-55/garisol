<?php

namespace App\Policies;

use App\Enums\UserType;
use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('customers.view');
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->can('customers.view') && $this->canSeeRecord($user, $customer->owner_id);
    }

    public function create(User $user): bool
    {
        return $user->can('customers.create');
    }

    public function update(User $user, Customer $customer): bool
    {
        if ($user->user_type === UserType::ADMIN || $user->hasRole('ADMIN')) {
            return true;
        }

        return $user->can('customers.edit') && $this->ownsOrPrivileged($user, $customer->owner_id, includeAccounts: false);
    }

    public function grade(User $user, Customer $customer): bool
    {
        return $user->can('customers.grade') && $this->canSeeRecord($user, $customer->owner_id);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->can('customers.delete') && $this->ownsOrPrivileged($user, $customer->owner_id, includeAccounts: false);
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

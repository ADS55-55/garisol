<?php

namespace App\Policies;

use App\Models\Dispatch;
use App\Models\User;
use App\Enums\UserType;

class DispatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('dispatch.view');
    }

    public function view(User $user, Dispatch $dispatch): bool
    {
        if (! $user->can('dispatch.view')) {
            return false;
        }

        if (! in_array($user->user_type, [UserType::AGENT, UserType::IN_HOUSE_SALES], true)) {
            return true;
        }

        $dispatch->loadMissing('salesOrder');
        $ownerId = $dispatch->salesOrder?->owner_id;

        return $ownerId !== null && (int) $ownerId === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('dispatch.create');
    }

    public function update(User $user, Dispatch $dispatch): bool
    {
        return $user->can('dispatch.edit');
    }
}

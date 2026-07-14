<?php

namespace App\Policies;

use App\Enums\ApprovalStatus;
use App\Enums\UserType;
use App\Models\ApprovalRequest;
use App\Models\User;

class ApprovalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('approvals.view');
    }

    public function view(User $user, ApprovalRequest $request): bool
    {
        if (! $user->can('approvals.view')) {
            return false;
        }

        if ($user->can('approvals.approve') || $user->user_type === UserType::SALES_HEAD) {
            return true;
        }

        return (int) $request->requested_by_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('approvals.create') || $user->can('customers.create');
    }

    public function approve(User $user, ApprovalRequest $request): bool
    {
        if (! $user->can('approvals.approve')) {
            return false;
        }

        if ($request->status === ApprovalStatus::PENDING_L2) {
            return $user->user_type === UserType::ADMIN || $user->hasRole('ADMIN');
        }

        return in_array($request->status, [ApprovalStatus::PENDING_L1, ApprovalStatus::PENDING_L2], true);
    }

    public function approveL2(User $user, ApprovalRequest $request): bool
    {
        return ($user->user_type === UserType::ADMIN || $user->hasRole('ADMIN'))
            && $request->status === ApprovalStatus::PENDING_L2;
    }
}

<?php

namespace App\Policies;

use App\Enums\UserType;
use App\Models\Lead;
use App\Models\User;

class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('customers.view') || $user->can('visits.view');
    }

    public function view(User $user, Lead $lead): bool
    {
        if (! ($user->can('customers.view') || $user->can('visits.view'))) {
            return false;
        }

        if ($user->user_type === UserType::SALES_HEAD) {
            return true;
        }

        return (int) $lead->met_by_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('customers.create') || $user->can('visits.create');
    }

    public function update(User $user, Lead $lead): bool
    {
        if (! ($user->can('customers.edit') || $user->can('visits.edit') || $user->can('customers.create'))) {
            return false;
        }

        if ($user->user_type === UserType::SALES_HEAD) {
            return true;
        }

        return (int) $lead->met_by_id === (int) $user->id;
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $user->can('customers.delete') && (
            $user->user_type === UserType::SALES_HEAD
            || (int) $lead->met_by_id === (int) $user->id
        );
    }
}

<?php

namespace App\Policies;

use App\Enums\UserType;
use App\Models\User;
use App\Models\Visit;

class VisitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('visits.view');
    }

    public function view(User $user, Visit $visit): bool
    {
        return $user->can('visits.view') && $this->ownsOrPrivileged($user, $visit);
    }

    public function create(User $user): bool
    {
        return $user->can('visits.create');
    }

    public function update(User $user, Visit $visit): bool
    {
        return $user->can('visits.edit') && $this->ownsOrPrivileged($user, $visit);
    }

    public function delete(User $user, Visit $visit): bool
    {
        return $user->can('visits.delete') && $this->ownsOrPrivileged($user, $visit);
    }

    private function ownsOrPrivileged(User $user, Visit $visit): bool
    {
        if ($user->user_type === UserType::SALES_HEAD) {
            return true;
        }

        return (int) $visit->by_id === (int) $user->id
            || (int) $visit->follow_up_owner_id === (int) $user->id
            || (int) optional($visit->customer)->owner_id === (int) $user->id;
    }
}

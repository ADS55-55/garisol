<?php

namespace App\Models\Concerns;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait ScopedToOwner
{
    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        if ($this->seesAllOwnedRecords($user)) {
            return $query;
        }

        return $query->where($this->ownershipColumn(), $user->id);
    }

    protected function ownershipColumn(): string
    {
        return 'owner_id';
    }

    protected function seesAllOwnedRecords(User $user): bool
    {
        return in_array($user->user_type, [
            UserType::ADMIN,
            UserType::SALES_HEAD,
            UserType::ACCOUNTS,
        ], true);
    }
}

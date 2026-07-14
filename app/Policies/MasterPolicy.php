<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class MasterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('masters.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $user->can('masters.view');
    }

    public function create(User $user): bool
    {
        return $user->can('masters.create');
    }

    public function update(User $user, Model $model): bool
    {
        return $user->can('masters.edit');
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->can('masters.delete');
    }
}

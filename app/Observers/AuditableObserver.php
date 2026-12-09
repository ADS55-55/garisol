<?php

namespace App\Observers;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalRequest;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AuditableObserver
{
    public function __construct(private readonly AuditService $audit) {}

    public function created(Model $model): void
    {
        $this->audit->logModel('created', $model, null, $this->audit->snapshot($model));
    }

    public function updated(Model $model): void
    {
        $before = [];
        $after = [];

        foreach ($model->getChanges() as $key => $value) {
            if (in_array($key, [$model->getUpdatedAtColumn(), 'remember_token', 'password'], true)) {
                continue;
            }

            $before[$key] = $model->getOriginal($key);
            $after[$key] = $value;
        }

        if ($before === [] && $after === []) {
            return;
        }

        $action = 'updated';
        if (array_key_exists('is_active', $after) && ! filter_var($after['is_active'], FILTER_VALIDATE_BOOLEAN)) {
            $action = 'deactivated';
        }
        if ($model instanceof ApprovalRequest && array_key_exists('status', $after)) {
            $status = $after['status'] instanceof ApprovalStatus ? $after['status']->value : (string) $after['status'];
            $action = match ($status) {
                ApprovalStatus::APPROVED->value => 'approved',
                ApprovalStatus::REJECTED->value => 'rejected',
                default => $action,
            };
        }

        $this->audit->logModel($action, $model, $before, $after);
    }

    public function deleted(Model $model): void
    {
        $usesSoftDeletes = in_array(SoftDeletes::class, class_uses_recursive($model), true);
        $action = $usesSoftDeletes && ! $model->isForceDeleting() ? 'deactivated' : 'deleted';
        $this->audit->logModel($action, $model, $this->audit->snapshot($model), null);
    }

    public function restored(Model $model): void
    {
        $this->audit->logModel('restored', $model, null, $this->audit->snapshot($model));
    }
}

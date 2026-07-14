<?php

namespace App\Observers;

use App\Services\AuditService;
use Illuminate\Database\Eloquent\Model;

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

        $this->audit->logModel('updated', $model, $before, $after);
    }

    public function deleted(Model $model): void
    {
        $this->audit->logModel('deleted', $model, $this->audit->snapshot($model), null);
    }

    public function restored(Model $model): void
    {
        $this->audit->logModel('restored', $model, null, $this->audit->snapshot($model));
    }
}

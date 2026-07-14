<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditService
{
    public function log(
        string $action,
        string $entityType,
        int|string|null $entityId = null,
        ?array $before = null,
        ?array $after = null,
        ?int $userId = null,
        ?string $ip = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before' => $before,
            'after' => $after,
            'ip' => $ip ?? Request::ip(),
            'created_at' => now(),
        ]);
    }

    public function logModel(string $action, Model $model, ?array $before = null, ?array $after = null): AuditLog
    {
        return $this->log(
            action: $action,
            entityType: $model->getMorphClass(),
            entityId: $model->getKey(),
            before: $before,
            after: $after ?? $this->snapshot($model),
        );
    }

    public function snapshot(Model $model): array
    {
        return collect($model->getAttributes())
            ->except([$model->getUpdatedAtColumn(), 'remember_token', 'password'])
            ->all();
    }
}

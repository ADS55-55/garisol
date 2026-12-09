<?php

namespace App\Services\ApprovalResolvers;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalRequest;
use App\Models\EmployeeExit;

class ExitAckResolver implements ApprovalResolver
{
    public function resolve(ApprovalRequest $request): void
    {
        if ($request->status !== ApprovalStatus::APPROVED) {
            return;
        }

        $id = $request->payload['employee_exit_id'] ?? $request->entity_id;
        $exit = $id ? EmployeeExit::query()->find($id) : null;
        if ($exit && ! $exit->acknowledged_at) {
            $exit->update(['acknowledged_at' => now()]);
        }
    }
}

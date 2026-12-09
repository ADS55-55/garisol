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
        ?string $module = null,
        ?string $entityLabel = null,
        ?string $userAgent = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'module' => $module,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'entity_label' => $entityLabel,
            'before' => $before,
            'after' => $after,
            'ip' => $ip ?? Request::ip(),
            'user_agent' => $userAgent ?? Request::userAgent(),
            'created_at' => now(),
        ]);
    }

    public function logModel(string $action, Model $model, ?array $before = null, ?array $after = null, ?string $module = null): AuditLog
    {
        return $this->log(
            action: $action,
            entityType: $model->getMorphClass(),
            entityId: $model->getKey(),
            before: $before,
            after: $after ?? $this->snapshot($model),
            module: $module ?? $this->moduleFor($model),
            entityLabel: $this->labelFor($model),
        );
    }

    public function moduleFor(Model $model): string
    {
        return match (class_basename($model)) {
            'User' => 'Users',
            'Category', 'Product', 'ProductPriceHistory', 'ChemicalGroup', 'Supplier', 'Warehouse', 'StorageLocation', 'UnitOfMeasure', 'PaymentTerm', 'NumberSeries', 'CustomerGrade', 'OrgUnit', 'TrialParameter', 'LeadSource' => 'Masters',
            'Customer', 'CustomerPrice', 'Lead', 'CustomerUpload' => 'CRM',
            'SalesOrder', 'SalesOrderLine', 'Dispatch', 'DispatchLine', 'Invoice', 'InvoiceLine' => 'Operations',
            'StockBatch', 'Grn', 'GrnLine', 'StockMovement', 'StockVariance' => 'Inventory',
            'PaymentReceipt', 'PaymentAllocation', 'CreditDebitNote' => 'Accounts',
            'ApprovalRequest' => 'Approvals',
            'Visit', 'VisitReport', 'PaymentCommitment' => 'Visits',
            'Target' => 'Targets',
            'Employee', 'AttendanceDay', 'LeaveRequest', 'PayrollRun', 'EmployeeExit' => 'HR',
            'Setting', 'Integration' => 'Control',
            'ReportSchedule', 'ReportRun' => 'REPORTS',
            default => class_basename($model),
        };
    }

    public function labelFor(Model $model): string
    {
        foreach (['entity_label', 'item_code', 'customer_code', 'email', 'label', 'name', 'code', 'invoice_number', 'order_number'] as $field) {
            $value = $model->getAttribute($field);
            if (is_scalar($value) && $value !== '') {
                return (string) $value;
            }
        }

        return '#'.$model->getKey();
    }

    public function snapshot(Model $model): array
    {
        return collect($model->getAttributes())
            ->except([$model->getUpdatedAtColumn(), 'remember_token', 'password'])
            ->all();
    }
}

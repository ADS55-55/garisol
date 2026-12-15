<?php

namespace App\Support;

use App\Enums\UserType;
use App\Models\User;

class WorkspaceAccess
{
    /**
     * @return list<array{id:string,label:string,short:string,items:list<array{permission:string,label:string}>}>
     */
    public static function workspaces(): array
    {
        return [
            ['id' => 'COMMAND', 'label' => 'CMD', 'short' => 'CMD', 'items' => [
                ['permission' => 'approvals.view', 'label' => 'Command desk and approvals'],
                ['permission' => 'approvals.approve', 'label' => 'Decide approvals'],
                ['permission' => 'targets.view', 'label' => 'Targets and team performance'],
                ['permission' => 'inventory.view', 'label' => 'Inventory snapshot'],
            ]],
            ['id' => 'CRM', 'label' => 'CRM', 'short' => 'CRM', 'items' => [
                ['permission' => 'customers.view', 'label' => 'Customers and leads'],
                ['permission' => 'customers.create', 'label' => 'Add customers'],
                ['permission' => 'customers.edit', 'label' => 'Edit customers'],
                ['permission' => 'customers.grade', 'label' => 'Set customer grade'],
                ['permission' => 'visits.view', 'label' => 'Visits, follow-ups, pipeline'],
                ['permission' => 'visits.create', 'label' => 'Log visits'],
                ['permission' => 'targets.view', 'label' => 'Sales team targets'],
            ]],
            ['id' => 'OPS', 'label' => 'Ops', 'short' => 'OPS', 'items' => [
                ['permission' => 'orders.view', 'label' => 'Sales orders'],
                ['permission' => 'orders.create', 'label' => 'New order'],
                ['permission' => 'orders.edit', 'label' => 'Edit orders'],
                ['permission' => 'invoices.view', 'label' => 'Invoices'],
                ['permission' => 'invoices.create', 'label' => 'Create invoices and cash sale'],
                ['permission' => 'dispatch.view', 'label' => 'Dispatch and deliveries'],
                ['permission' => 'dispatch.create', 'label' => 'Create dispatch'],
            ]],
            ['id' => 'INVENTORY', 'label' => 'Inventory', 'short' => 'INV', 'items' => [
                ['permission' => 'inventory.view', 'label' => 'Stock, batches, alerts'],
                ['permission' => 'inventory.create', 'label' => 'Inward and adjustments'],
                ['permission' => 'inventory.edit', 'label' => 'Edit stock'],
                ['permission' => 'inventory.approve', 'label' => 'Approve stock changes'],
            ]],
            ['id' => 'ACCOUNTS', 'label' => 'Accounts', 'short' => 'ACCTS', 'items' => [
                ['permission' => 'accounts.view', 'label' => 'Receivables, receipts, ledger'],
                ['permission' => 'accounts.create', 'label' => 'Record receipts and notes'],
                ['permission' => 'accounts.edit', 'label' => 'Edit accounts'],
                ['permission' => 'accounts.approve', 'label' => 'Approve accounts'],
            ]],
            ['id' => 'HR', 'label' => 'HR', 'short' => 'HR', 'items' => [
                ['permission' => 'hr.view', 'label' => 'Employees, attendance, leave'],
                ['permission' => 'hr.create', 'label' => 'Add HR records'],
                ['permission' => 'hr.edit', 'label' => 'Edit HR records'],
                ['permission' => 'hr.approve', 'label' => 'Approve leave and exits'],
                ['permission' => 'hr.salary.view', 'label' => 'Payroll and PF'],
            ]],
            ['id' => 'REPORTS', 'label' => 'Reports', 'short' => 'RPT', 'items' => [
                ['permission' => 'reports.view', 'label' => 'All reports'],
            ]],
            ['id' => 'CONTROL', 'label' => 'Control', 'short' => 'CTRL', 'items' => [
                ['permission' => 'masters.view', 'label' => 'Masters and entities'],
                ['permission' => 'users.view', 'label' => 'Users and roles'],
                ['permission' => 'users.create', 'label' => 'Create users'],
                ['permission' => 'users.edit', 'label' => 'Edit users and permissions'],
                ['permission' => 'audit.view', 'label' => 'Audit log'],
                ['permission' => 'settings.view', 'label' => 'Settings and integrations'],
            ]],
        ];
    }

    /**
     * @return list<string>
     */
    public static function permissionsFor(string $workspaceId): array
    {
        $workspace = collect(self::workspaces())->firstWhere('id', $workspaceId);

        return $workspace
            ? collect($workspace['items'])->pluck('permission')->unique()->values()->all()
            : [];
    }

    /**
     * @param  list<string>  $access
     */
    public static function workspaceIsComplete(string $workspaceId, array $access): bool
    {
        $needed = self::permissionsFor($workspaceId);

        return $needed !== [] && count(array_diff($needed, $access)) === 0;
    }

    /**
     * @return list<string>
     */
    public static function shortsFor(User $user): array
    {
        if ($user->user_type === UserType::ADMIN || $user->hasRole('ADMIN')) {
            return ['All'];
        }

        return collect(self::workspaces())
            ->filter(function (array $workspace) use ($user) {
                foreach ($workspace['items'] as $item) {
                    if ($user->can($item['permission'])) {
                        return true;
                    }
                }

                return false;
            })
            ->pluck('short')
            ->all();
    }
}

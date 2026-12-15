<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $modules = [
            'masters', 'users', 'customers', 'approvals', 'visits', 'orders',
            'dispatch', 'invoices', 'inventory', 'accounts', 'targets', 'settings', 'audit',
            'hr', 'reports',
        ];

        $actions = ['view', 'create', 'edit', 'delete', 'approve'];

        $permissions = [];
        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $permissions[] = "{$module}.{$action}";
            }
        }

        $permissions[] = 'hr.salary.view';
        $permissions[] = 'customers.grade';

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        $rolePermissions = [
            'ADMIN' => $permissions,
            'SALES_HEAD' => [
                'customers.view', 'customers.create', 'customers.edit', 'customers.approve', 'customers.grade',
                'approvals.view', 'approvals.approve',
                'visits.view', 'visits.create', 'visits.edit', 'visits.approve',
                'orders.view', 'orders.create', 'orders.edit', 'orders.approve',
                'dispatch.view',
                'invoices.view',
                'targets.view',
                'audit.view',
            ],
            'IN_HOUSE_SALES' => [
                'customers.view', 'customers.create', 'customers.edit',
                'approvals.view', 'approvals.create',
                'visits.view', 'visits.create', 'visits.edit',
                'orders.view', 'orders.create', 'orders.edit',
                'dispatch.view',
                'invoices.view',
                'targets.view',
            ],
            'AGENT' => [
                'customers.view', 'customers.create',
                'approvals.view', 'approvals.create',
                'visits.view', 'visits.create', 'visits.edit',
                'orders.view', 'orders.create',
                'dispatch.view',
                'invoices.view',
            ],
            'INVENTORY' => [
                'masters.view',
                'inventory.view', 'inventory.create', 'inventory.edit', 'inventory.approve',
                'dispatch.view', 'dispatch.create', 'dispatch.edit',
                'orders.view',
            ],
            'ACCOUNTS' => [
                'customers.view',
                'orders.view',
                'dispatch.view',
                'invoices.view', 'invoices.create', 'invoices.edit', 'invoices.approve',
                'accounts.view', 'accounts.create', 'accounts.edit', 'accounts.approve',
                'reports.view',
                'approvals.view', 'approvals.create',
            ],
            'HR' => [
                'hr.view', 'hr.create', 'hr.edit', 'hr.approve',
                'hr.salary.view',
                'reports.view',
            ],
        ];

        foreach ($rolePermissions as $roleName => $perms) {
            $role = Role::findOrCreate($roleName);
            $role->syncPermissions($perms);
        }

        $presets = [
            'MANAGEMENT' => ['customers.view', 'customers.grade', 'approvals.view', 'approvals.approve', 'orders.view', 'invoices.view', 'accounts.view', 'reports.view', 'audit.view', 'targets.view'],
            'INVOICING' => ['invoices.view', 'invoices.create', 'invoices.edit', 'orders.view', 'dispatch.view', 'customers.view'],
            'DISPATCH' => ['dispatch.view', 'dispatch.create', 'dispatch.edit', 'orders.view', 'inventory.view'],
            'DELIVERY' => ['dispatch.view', 'orders.view'],
            'EMPLOYEE' => [],
        ];

        foreach ($presets as $name => $perms) {
            $role = Role::findOrCreate($name);
            if ($name === 'EMPLOYEE' || $role->permissions()->count() === 0) {
                $role->syncPermissions($perms);
            }
        }
    }
}

<?php

namespace App\Support;

use App\Enums\UserType;
use App\Models\User;

class Navigation
{
    /**
     * Staff workspaces in switcher order. Portal users never see this list.
     *
     * @return list<array{id:string,label:string,short:string,icon:string,home:string,permission:array|string|null}>
     */
    public static function definitions(): array
    {
        return [
            ['id' => 'COMMAND', 'label' => 'Command', 'short' => 'CMD', 'icon' => 'command', 'home' => 'command.overview', 'permission' => ['approvals.view', 'targets.view']],
            ['id' => 'CRM', 'label' => 'CRM', 'short' => 'CRM', 'icon' => 'contact', 'home' => 'crm.customers', 'permission' => ['customers.view', 'visits.view', 'targets.view']],
            ['id' => 'OPS', 'label' => 'Operations', 'short' => 'OPS', 'icon' => 'package', 'home' => 'ops.orders', 'permission' => ['orders.view', 'orders.create', 'dispatch.view', 'invoices.view', 'invoices.create']],
            ['id' => 'INVENTORY', 'label' => 'Inventory', 'short' => 'INV', 'icon' => 'boxes', 'home' => 'inv.stock', 'permission' => 'inventory.view'],
            ['id' => 'ACCOUNTS', 'label' => 'Accounts', 'short' => 'ACCTS', 'icon' => 'landmark', 'home' => 'accounts.receivables', 'permission' => 'accounts.view'],
            ['id' => 'HR', 'label' => 'HR', 'short' => 'HR', 'icon' => 'id-card', 'home' => 'hr.dashboard', 'permission' => 'hr.view'],
            ['id' => 'REPORTS', 'label' => 'Reports', 'short' => 'RPT', 'icon' => 'chart-column', 'home' => 'reports.index', 'permission' => 'reports.view'],
            ['id' => 'CONTROL', 'label' => 'Control', 'short' => 'CTRL', 'icon' => 'shield-check', 'home' => 'control.masters', 'permission' => ['masters.view', 'users.view', 'audit.view', 'settings.view']],
        ];
    }

    /**
     * @return list<array{id:string,label:string,short:string,icon:string,home:string,home_params:array<string,mixed>}>
     */
    public static function workspaces(User $user): array
    {
        if (self::isPortalUser($user)) {
            return [
                [
                    'id' => 'PORTAL',
                    'label' => 'Portal',
                    'short' => 'PORTAL',
                    'icon' => 'contact',
                    'home' => 'portal.today',
                    'home_params' => [],
                ],
            ];
        }

        return collect(self::definitions())
            ->filter(fn (array $workspace) => self::allowed($user, $workspace['permission']))
            ->map(function (array $workspace) use ($user) {
                $first = null;
                foreach (self::groups($user, $workspace['id']) as $group) {
                    if ($group['items'] !== []) {
                        $first = $group['items'][0];
                        break;
                    }
                }

                if ($first === null) {
                    return null;
                }

                return [
                    'id' => $workspace['id'],
                    'label' => $workspace['label'],
                    'short' => $workspace['short'],
                    'icon' => $workspace['icon'],
                    'home' => $first['route'],
                    'home_params' => $first['params'] ?? [],
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return list<array{label:?string,items:list<array{label:string,route:string,icon:string,permission:?string,params?:array,active?:array|string,unless?:list<string>,highlight?:bool}>}>
     */
    public static function groups(User $user, string $workspace): array
    {
        $map = [
            'COMMAND' => [
                ['label' => null, 'items' => [
                    ['label' => 'Overview', 'route' => 'command.overview', 'icon' => 'layout-dashboard', 'permission' => null],
                    ['label' => 'Action Inbox', 'route' => 'command.inbox', 'icon' => 'inbox', 'permission' => null],
                    ['label' => 'Sales Analysis', 'route' => 'command.sales-analysis', 'icon' => 'trending-up', 'permission' => null],
                    ['label' => 'Collections & Receivables', 'route' => 'command.collections', 'icon' => 'wallet', 'permission' => null],
                    ['label' => 'Inventory View', 'route' => 'command.inventory', 'icon' => 'boxes', 'permission' => 'inventory.view'],
                    ['label' => 'Team Performance', 'route' => 'command.performance', 'icon' => 'activity', 'permission' => 'targets.view'],
                    ['label' => 'Customer Intelligence', 'route' => 'command.intelligence', 'icon' => 'users-round', 'permission' => null],
                    ['label' => 'Approvals', 'route' => 'command.approvals', 'icon' => 'circle-check', 'permission' => 'approvals.view', 'active' => 'command.approvals*'],
                    ['label' => 'Set Targets', 'route' => 'command.targets', 'icon' => 'target', 'permission' => 'targets.view'],
                ]],
            ],
            'CRM' => [
                ['label' => null, 'items' => [
                    ['label' => 'CRM customers', 'route' => self::isPortalUser($user) ? 'portal.customers' : 'crm.customers', 'icon' => 'building-2', 'permission' => 'customers.view', 'active' => self::isPortalUser($user) ? 'portal.customers*' : 'crm.customers*'],
                    ['label' => 'Leads', 'route' => self::isPortalUser($user) ? 'portal.leads' : 'crm.leads', 'icon' => 'sparkles', 'permission' => 'customers.view'],
                    ['label' => 'Onboarding', 'route' => 'crm.onboarding', 'icon' => 'clipboard-check', 'permission' => 'customers.create', 'active' => 'crm.onboarding*'],
                    ['label' => 'Sales Team', 'route' => 'crm.team', 'icon' => 'users', 'permission' => 'targets.view'],
                    ['label' => 'Visit Feed', 'route' => self::isPortalUser($user) ? 'portal.visits' : 'crm.visits', 'icon' => 'activity', 'permission' => 'visits.view'],
                    ['label' => 'Visit Reports', 'route' => 'crm.visit-reports', 'icon' => 'file-clock', 'permission' => 'visits.view'],
                    ['label' => 'Follow-ups', 'route' => 'crm.followups', 'icon' => 'bell-ring', 'permission' => 'visits.view'],
                    ['label' => 'Pipeline', 'route' => 'crm.pipeline', 'icon' => 'kanban-square', 'permission' => 'visits.view'],
                    ['label' => 'My Approvals (L1)', 'route' => 'command.approvals', 'icon' => 'circle-check', 'permission' => 'approvals.view', 'params' => ['level' => 1], 'active' => 'command.approvals'],
                ]],
            ],
            'OPS' => [
                ['label' => 'Sales', 'items' => [
                    ['label' => 'Sales Orders', 'route' => 'ops.orders', 'icon' => 'file-text', 'permission' => 'orders.view', 'active' => ['ops.orders', 'ops.orders.show']],
                    ['label' => 'New Order', 'route' => 'ops.orders.create', 'icon' => 'file-plus', 'permission' => 'orders.create'],
                ]],
                ['label' => 'Invoicing', 'items' => [
                    ['label' => 'Invoicing Queue', 'route' => 'ops.invoicing', 'icon' => 'list-ordered', 'permission' => 'invoices.view'],
                    ['label' => 'Invoices', 'route' => 'ops.invoices', 'icon' => 'receipt', 'permission' => 'invoices.view', 'active' => 'ops.invoices*', 'unless' => ['cash_sale']],
                    ['label' => 'Cash Sale', 'route' => 'ops.invoices', 'icon' => 'banknote', 'permission' => 'invoices.create', 'params' => ['cash_sale' => 1], 'active' => 'ops.invoices*'],
                ]],
                ['label' => 'Dispatch', 'items' => [
                    ['label' => 'Dispatch Queue', 'route' => 'ops.dispatch', 'icon' => 'truck', 'permission' => 'dispatch.view', 'active' => ['ops.dispatch', 'ops.dispatch.create', 'ops.dispatch.challan']],
                    ['label' => 'Deliveries', 'route' => 'ops.deliveries', 'icon' => 'map-pin', 'permission' => 'dispatch.view'],
                ]],
            ],
            'INVENTORY' => [
                ['label' => 'Stock', 'items' => [
                    ['label' => 'Current Stock', 'route' => 'inv.stock', 'icon' => 'boxes', 'permission' => 'inventory.view'],
                    ['label' => 'Quarantine & Hold', 'route' => 'inv.quarantine', 'icon' => 'shield-alert', 'permission' => 'inventory.view'],
                    ['label' => 'Batches & Barcodes', 'route' => 'inv.batches', 'icon' => 'barcode', 'permission' => 'inventory.view'],
                    ['label' => 'Alerts', 'route' => 'inv.alerts', 'icon' => 'triangle-alert', 'permission' => 'inventory.view'],
                ]],
                ['label' => 'Movements', 'items' => [
                    ['label' => 'Purchase orders', 'route' => 'inv.purchase-orders', 'icon' => 'file-plus', 'permission' => 'inventory.view', 'active' => 'inv.purchase-orders*'],
                    ['label' => 'Inward (GRN)', 'route' => 'inv.inward', 'icon' => 'package-open', 'permission' => 'inventory.view'],
                    ['label' => 'Outward / Issue', 'route' => 'inv.outward', 'icon' => 'package-minus', 'permission' => 'inventory.view'],
                    ['label' => 'Returns & Replacement', 'route' => 'inv.returns', 'icon' => 'rotate-ccw', 'permission' => 'inventory.view'],
                    ['label' => 'Adjustments', 'route' => 'inv.adjustments', 'icon' => 'sliders-horizontal', 'permission' => 'inventory.view'],
                ]],
                ['label' => 'Sampling', 'items' => [
                    ['label' => 'Samples', 'route' => 'inv.samples', 'icon' => 'file-clock', 'permission' => 'inventory.view', 'active' => 'inv.samples*'],
                ]],
            ],
            'ACCOUNTS' => [
                ['label' => 'Books', 'items' => [
                    ['label' => 'Journals', 'route' => 'accounts.journals', 'icon' => 'notebook-pen', 'permission' => 'accounts.view'],
                    ['label' => 'GST', 'route' => 'accounts.gst', 'icon' => 'percent', 'permission' => 'accounts.view'],
                ]],
                ['label' => 'Customer ledger', 'items' => [
                    ['label' => 'Customer ledger', 'route' => 'accounts.ledger', 'icon' => 'book-open', 'permission' => 'accounts.view'],
                    ['label' => 'Trial balance', 'route' => 'accounts.trial-balance', 'icon' => 'scale', 'permission' => 'accounts.view'],
                ]],
                ['label' => 'Actions', 'items' => [
                    ['label' => 'Receivables', 'route' => 'accounts.receivables', 'icon' => 'wallet', 'permission' => 'accounts.view', 'active' => ['accounts.receivables', 'accounts.receivables.book', 'accounts.receivables.collect', 'accounts.receivables.history']],
                    ['label' => 'Payables', 'route' => 'accounts.payables', 'icon' => 'landmark', 'permission' => 'accounts.view', 'active' => ['accounts.payables', 'accounts.payables.book', 'accounts.payables.grn', 'accounts.payables.sundry', 'accounts.payables.history']],
                ]],
                ['label' => 'Notes', 'items' => [
                    ['label' => 'Credit notes', 'route' => 'accounts.notes', 'icon' => 'file-minus-2', 'permission' => 'accounts.view', 'params' => ['type' => 'credit'], 'active' => ['accounts.notes', 'accounts.notes.raise', 'accounts.notes.history']],
                    ['label' => 'Debit notes', 'route' => 'accounts.notes', 'icon' => 'file-plus-2', 'permission' => 'accounts.view', 'params' => ['type' => 'debit'], 'active' => ['accounts.notes', 'accounts.notes.raise', 'accounts.notes.history']],
                ]],
            ],
            'HR' => [
                ['label' => null, 'items' => [
                    ['label' => 'HR Dashboard', 'route' => 'hr.dashboard', 'icon' => 'layout-dashboard', 'permission' => 'hr.view'],
                    ['label' => 'Employees', 'route' => 'hr.employees', 'icon' => 'users', 'permission' => 'hr.view'],
                    ['label' => 'Attendance', 'route' => 'hr.attendance', 'icon' => 'calendar-check', 'permission' => 'hr.view'],
                    ['label' => 'Leave', 'route' => 'hr.leave', 'icon' => 'plane', 'permission' => 'hr.view'],
                    ['label' => 'Payroll & Payslips', 'route' => 'hr.payroll', 'icon' => 'file-spreadsheet', 'permission' => 'hr.salary.view'],
                    ['label' => 'PF & ESI', 'route' => 'hr.statutory', 'icon' => 'shield-check', 'permission' => 'hr.salary.view'],
                    ['label' => 'Exits & Attrition', 'route' => 'hr.exits', 'icon' => 'log-out', 'permission' => 'hr.view'],
                    ['label' => 'Documents & Policies', 'route' => 'hr.documents', 'icon' => 'folder-open', 'permission' => 'hr.view'],
                    ['label' => 'HR Setup', 'route' => 'hr.setup', 'icon' => 'settings-2', 'permission' => 'hr.view'],
                ]],
            ],
            'REPORTS' => [
                ['label' => 'Library', 'items' => [
                    ['label' => 'All reports', 'route' => 'reports.index', 'icon' => 'layout-grid', 'permission' => 'reports.view', 'count' => 49],
                ]],
                ['label' => 'By area', 'items' => [
                    ['label' => 'Sales', 'route' => 'reports.sales', 'icon' => 'trending-up', 'permission' => 'reports.view', 'count' => 9],
                    ['label' => 'Collections', 'route' => 'reports.collections', 'icon' => 'wallet', 'permission' => 'reports.view', 'count' => 7],
                    ['label' => 'Inventory & Trials', 'route' => 'reports.inventory', 'icon' => 'flask-conical', 'permission' => 'reports.view', 'count' => 12],
                    ['label' => 'Invoicing & Dispatch', 'route' => 'reports.invoicing', 'icon' => 'truck', 'permission' => 'reports.view', 'count' => 5],
                    ['label' => 'HR', 'route' => 'reports.hr', 'icon' => 'id-card', 'permission' => 'reports.view', 'count' => 9],
                    ['label' => 'Management', 'route' => 'reports.management', 'icon' => 'briefcase', 'permission' => 'reports.view', 'count' => 7],
                ]],
                ['label' => 'Delivery', 'items' => [
                    ['label' => 'Scheduled reports', 'route' => 'reports.scheduled', 'icon' => 'calendar-sync', 'permission' => 'reports.view'],
                ]],
            ],
            'CONTROL' => [
                ['label' => null, 'items' => [
                    ['label' => 'Masters', 'route' => 'control.masters', 'icon' => 'database', 'permission' => 'masters.view', 'active' => 'control.masters*'],
                    ['label' => 'Users & Roles', 'route' => 'control.users', 'icon' => 'user-cog', 'permission' => 'users.view', 'active' => 'control.users*'],
                    ['label' => 'Audit Log', 'route' => 'control.audit', 'icon' => 'scroll-text', 'permission' => 'audit.view'],
                    ['label' => 'Settings', 'route' => 'control.settings', 'icon' => 'settings', 'permission' => 'settings.view'],
                    ['label' => 'Integrations', 'route' => 'control.integrations', 'icon' => 'plug', 'permission' => 'settings.view'],
                ]],
                ['label' => 'Entities', 'items' => [
                    ['label' => 'Suppliers', 'route' => 'control.entities', 'icon' => 'truck', 'permission' => 'masters.view', 'active' => 'control.entities*'],
                    ['label' => 'Customers', 'route' => 'control.customers', 'icon' => 'building-2', 'permission' => 'customers.view', 'active' => 'control.customers*'],
                ]],
                ['label' => 'Pricing', 'items' => [
                    ['label' => 'Buyer', 'route' => 'control.pricing.buyer', 'icon' => 'tags', 'permission' => 'masters.view', 'active' => 'control.pricing.buyer'],
                    ['label' => 'Supplier', 'route' => 'control.pricing.supplier', 'icon' => 'truck', 'permission' => 'masters.view', 'active' => 'control.pricing.supplier'],
                ]],
            ],
            'PORTAL' => [
                ['label' => null, 'items' => array_values(array_filter([
                    ['label' => 'Today', 'route' => 'portal.today', 'icon' => 'map-pin', 'permission' => null],
                    ['label' => 'Follow-ups', 'route' => 'portal.followups', 'icon' => 'bell-ring', 'permission' => 'visits.view'],
                    ['label' => 'Dashboard', 'route' => 'portal.home', 'icon' => 'layout-dashboard', 'permission' => null],
                    ['label' => 'My Customers', 'route' => 'portal.customers', 'icon' => 'building-2', 'permission' => 'customers.view', 'active' => 'portal.customers*'],
                    ['label' => 'Visits', 'route' => 'portal.visits', 'icon' => 'activity', 'permission' => 'visits.view'],
                    ['label' => 'Orders', 'route' => 'portal.orders', 'icon' => 'file-text', 'permission' => 'orders.view', 'active' => 'portal.orders*'],
                    $user->user_type === UserType::IN_HOUSE_SALES
                        ? ['label' => 'Targets', 'route' => 'portal.targets', 'icon' => 'target', 'permission' => 'targets.view']
                        : null,
                    ['label' => 'Notifications', 'route' => 'portal.notifications', 'icon' => 'bell', 'permission' => null],
                ]))],
            ],
        ];

        $groups = $map[$workspace] ?? [];

        return collect($groups)
            ->map(function (array $group) use ($user) {
                $items = collect($group['items'])
                    ->filter(fn (array $item) => self::allowed($user, $item['permission'] ?? null))
                    ->values()
                    ->all();

                return ['label' => $group['label'], 'items' => $items];
            })
            ->filter(fn (array $group) => $group['items'] !== [])
            ->values()
            ->all();
    }

    public static function workspaceFromRoute(?string $routeName): ?string
    {
        if ($routeName === null || $routeName === '') {
            return null;
        }

        // CRM → My Approvals (L1) opens the command queue filtered to level 1.
        if ($routeName === 'command.approvals' && (string) request()->query('level') === '1') {
            return 'CRM';
        }

        return match (true) {
            str_starts_with($routeName, 'command.') => 'COMMAND',
            str_starts_with($routeName, 'crm.') => 'CRM',
            str_starts_with($routeName, 'ops.') => 'OPS',
            str_starts_with($routeName, 'inv.') => 'INVENTORY',
            str_starts_with($routeName, 'accounts.') => 'ACCOUNTS',
            str_starts_with($routeName, 'hr.') || str_starts_with($routeName, 'me.') => 'HR',
            str_starts_with($routeName, 'reports.') => 'REPORTS',
            str_starts_with($routeName, 'control.') => 'CONTROL',
            str_starts_with($routeName, 'portal.') => 'PORTAL',
            default => null,
        };
    }

    /**
     * @param  array{route:string,params?:array<string,mixed>,active?:array<int,string>|string,unless?:list<string>,highlight?:bool}  $item
     */
    public static function itemIsActive(array $item): bool
    {
        if (array_key_exists('highlight', $item) && $item['highlight'] === false) {
            return false;
        }

        $patterns = (array) ($item['active'] ?? $item['route']);
        if (! request()->routeIs(...$patterns)) {
            return false;
        }

        foreach ($item['unless'] ?? [] as $key) {
            if (request()->filled($key)) {
                return false;
            }
        }

        foreach ($item['params'] ?? [] as $key => $value) {
            if ((string) request()->query($key) !== (string) $value) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array{route:string,params?:array<string,mixed>}  $item
     */
    public static function itemUrl(array $item): string
    {
        return route($item['route'], $item['params'] ?? []);
    }

    public static function isDeliveryUser(User $user): bool
    {
        return $user->user_type === UserType::DELIVERY_PERSON || $user->hasRole('DELIVERY');
    }

    public static function isPortalUser(User $user): bool
    {
        return in_array($user->user_type, [UserType::AGENT, UserType::IN_HOUSE_SALES], true);
    }

    public static function homeRoute(User $user): string
    {
        if (self::isPortalUser($user)) {
            return 'portal.today';
        }

        if (self::isDeliveryUser($user)) {
            return 'delivery.home';
        }

        return match ($user->user_type) {
            UserType::ADMIN, UserType::MANAGEMENT => 'command.overview',
            UserType::SALES_HEAD => 'crm.customers',
            UserType::INVENTORY => 'inv.stock',
            UserType::ACCOUNTS => 'accounts.receivables',
            UserType::HR => 'hr.dashboard',
            UserType::EMPLOYEE => 'me.home',
            UserType::INVOICING => 'ops.invoicing',
            UserType::DISPATCH => 'ops.dispatch',
            default => $user->hasRole('HR') ? 'hr.dashboard' : 'command.overview',
        };
    }

    private static function allowed(User $user, array|string|null $permission): bool
    {
        if ($permission === null || $permission === [] || $permission === '') {
            return true;
        }

        foreach ((array) $permission as $name) {
            if ($user->can($name)) {
                return true;
            }
        }

        return false;
    }
}

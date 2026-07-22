<?php

namespace App\Support;

use App\Enums\UserType;
use App\Models\User;

class Navigation
{
    /**
     * @return list<array{id:string,label:string,short:string,icon:string,home:string}>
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
                ],
            ];
        }

        return [
            ['id' => 'COMMAND', 'label' => 'Command', 'short' => 'CMD', 'icon' => 'command', 'home' => 'command.overview'],
            ['id' => 'CRM', 'label' => 'CRM', 'short' => 'CRM', 'icon' => 'contact', 'home' => 'crm.customers'],
            ['id' => 'OPS', 'label' => 'Operations', 'short' => 'OPS', 'icon' => 'package', 'home' => 'ops.orders'],
            ['id' => 'CONTROL', 'label' => 'Control', 'short' => 'CTRL', 'icon' => 'shield-check', 'home' => 'control.masters'],
        ];
    }

    /**
     * @return list<array{label:?string,items:list<array{label:string,route:string,icon:string,permission:?string}>}>
     */
    public static function groups(User $user, string $workspace): array
    {
        $map = [
            'COMMAND' => [
                ['label' => null, 'items' => [
                    ['label' => 'Overview', 'route' => 'command.overview', 'icon' => 'layout-dashboard', 'permission' => null],
                    ['label' => 'Approvals', 'route' => 'command.approvals', 'icon' => 'badge-check', 'permission' => 'approvals.view'],
                    ['label' => 'Set Targets', 'route' => 'command.targets', 'icon' => 'target', 'permission' => 'targets.view'],
                    ['label' => 'Performance', 'route' => 'command.performance', 'icon' => 'activity', 'permission' => 'targets.view'],
                ]],
            ],
            'CRM' => [
                ['label' => null, 'items' => [
                    ['label' => 'Customers', 'route' => self::isPortalUser($user) ? 'portal.customers' : 'crm.customers', 'icon' => 'building-2', 'permission' => 'customers.view'],
                    ['label' => 'Leads', 'route' => self::isPortalUser($user) ? 'portal.leads' : 'crm.leads', 'icon' => 'sparkles', 'permission' => 'customers.view'],
                    ['label' => 'Visit Feed', 'route' => self::isPortalUser($user) ? 'portal.visits' : 'crm.visits', 'icon' => 'activity', 'permission' => 'visits.view'],
                    ['label' => 'Follow-Ups', 'route' => 'crm.followups', 'icon' => 'bell-ring', 'permission' => 'visits.view'],
                    ['label' => 'Pipeline', 'route' => 'crm.pipeline', 'icon' => 'kanban-square', 'permission' => 'visits.view'],
                    ['label' => 'Sales Team', 'route' => 'crm.team', 'icon' => 'users', 'permission' => 'targets.view'],
                    ['label' => 'Price Lists', 'route' => 'crm.pricelists', 'icon' => 'tags', 'permission' => 'customers.view'],
                ]],
            ],
            'OPS' => [
                ['label' => 'Sales', 'items' => [
                    ['label' => 'Sales Orders', 'route' => 'ops.orders', 'icon' => 'file-text', 'permission' => 'orders.view'],
                    ['label' => 'Dispatch', 'route' => 'ops.dispatch', 'icon' => 'truck', 'permission' => 'dispatch.view'],
                    ['label' => 'Invoices', 'route' => 'ops.invoices', 'icon' => 'receipt', 'permission' => 'invoices.view'],
                ]],
                ['label' => 'Inventory', 'items' => [
                    ['label' => 'Current Stock', 'route' => 'ops.inventory.stock', 'icon' => 'boxes', 'permission' => 'inventory.view'],
                    ['label' => 'Inward (GRN)', 'route' => 'ops.inventory.inward', 'icon' => 'package-plus', 'permission' => 'inventory.view'],
                    ['label' => 'Outward / Issue', 'route' => 'ops.inventory.outward', 'icon' => 'package-minus', 'permission' => 'inventory.view'],
                    ['label' => 'Adjustments', 'route' => 'ops.inventory.adjustments', 'icon' => 'sliders-horizontal', 'permission' => 'inventory.view'],
                ]],
                ['label' => 'Accounts', 'items' => [
                    ['label' => 'Receivables', 'route' => 'ops.accounts.receivables', 'icon' => 'wallet-cards', 'permission' => 'accounts.view'],
                    ['label' => 'Payment Receipts', 'route' => 'ops.accounts.receipts', 'icon' => 'banknote', 'permission' => 'accounts.view'],
                    ['label' => 'Credit / Debit Notes', 'route' => 'ops.accounts.notes', 'icon' => 'file-minus-2', 'permission' => 'accounts.view'],
                ]],
            ],
            'CONTROL' => [
                ['label' => null, 'items' => [
                    ['label' => 'Masters', 'route' => 'control.masters', 'icon' => 'database', 'permission' => 'masters.view'],
                    ['label' => 'Users & Roles', 'route' => 'control.users', 'icon' => 'user-cog', 'permission' => 'users.view'],
                    ['label' => 'Audit Log', 'route' => 'control.audit', 'icon' => 'scroll-text', 'permission' => 'audit.view'],
                    ['label' => 'Settings', 'route' => 'control.settings', 'icon' => 'settings', 'permission' => 'settings.view'],
                ]],
            ],
            'PORTAL' => [
                ['label' => null, 'items' => array_values(array_filter([
                    ['label' => 'Today', 'route' => 'portal.today', 'icon' => 'map-pin', 'permission' => null],
                    ['label' => 'Follow-ups', 'route' => 'portal.followups', 'icon' => 'bell-ring', 'permission' => 'visits.view'],
                    ['label' => 'Dashboard', 'route' => 'portal.home', 'icon' => 'layout-dashboard', 'permission' => null],
                    ['label' => 'My Customers', 'route' => 'portal.customers', 'icon' => 'building-2', 'permission' => 'customers.view'],
                    ['label' => 'Visits', 'route' => 'portal.visits', 'icon' => 'activity', 'permission' => 'visits.view'],
                    ['label' => 'Orders', 'route' => 'portal.orders', 'icon' => 'file-text', 'permission' => 'orders.view'],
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
                    ->filter(fn (array $item) => blank($item['permission']) || $user->can($item['permission']))
                    ->values()
                    ->all();

                return ['label' => $group['label'], 'items' => $items];
            })
            ->filter(fn (array $group) => $group['items'] !== [])
            ->values()
            ->all();
    }

    public static function isPortalUser(User $user): bool
    {
        return in_array($user->user_type, [UserType::AGENT, UserType::IN_HOUSE_SALES], true);
    }

    public static function homeRoute(User $user): string
    {
        return self::isPortalUser($user) ? 'portal.today' : 'command.overview';
    }
}

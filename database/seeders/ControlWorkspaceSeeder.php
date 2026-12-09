<?php

namespace Database\Seeders;

use App\Enums\BalanceRule;
use App\Enums\HazardClass;
use App\Enums\OrgUnitType;
use App\Enums\ScoringType;
use App\Enums\SupplierType;
use App\Models\ChemicalGroup;
use App\Models\CustomerGrade;
use App\Models\NumberSeries;
use App\Models\OrgUnit;
use App\Models\PaymentTerm;
use App\Models\Setting;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\TrialParameter;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ControlWorkspaceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Water-base', 'Oil-base', 'Other'] as $name) {
            ChemicalGroup::query()->updateOrCreate(['name' => $name], ['is_active' => true]);
        }

        $units = [
            'KG' => ['name' => 'Kilogram', 'factor' => 1, 'base' => null],
            'MT' => ['name' => 'Metric tonne', 'factor' => 1000, 'base' => 'KG'],
            'LTR' => ['name' => 'Litre', 'factor' => 1, 'base' => null],
            'DRUM' => ['name' => 'Drum', 'factor' => 200, 'base' => 'LTR'],
            'BAG' => ['name' => 'Bag', 'factor' => 25, 'base' => 'KG'],
            'PCS' => ['name' => 'Piece', 'factor' => 1, 'base' => null],
        ];
        foreach ($units as $code => $unit) {
            UnitOfMeasure::query()->updateOrCreate(['code' => $code], [
                'name' => $unit['name'],
                'base_factor' => $unit['factor'],
                'is_active' => true,
            ]);
        }
        foreach ($units as $code => $unit) {
            if ($unit['base']) {
                UnitOfMeasure::query()->where('code', $code)->update([
                    'base_unit_id' => UnitOfMeasure::query()->where('code', $unit['base'])->value('id'),
                ]);
            }
        }

        $terms = [
            ['label' => '100% Advance', 'credit_days' => 0, 'advance_pct' => 100, 'balance_rule' => BalanceRule::NONE->value, 'is_default' => false],
            ['label' => 'Net 30', 'credit_days' => 30, 'advance_pct' => 0, 'balance_rule' => BalanceRule::NONE->value, 'is_default' => true],
            ['label' => 'Net 45', 'credit_days' => 45, 'advance_pct' => 0, 'balance_rule' => BalanceRule::NONE->value, 'is_default' => false],
            ['label' => 'Net 60', 'credit_days' => 60, 'advance_pct' => 0, 'balance_rule' => BalanceRule::NONE->value, 'is_default' => false],
            ['label' => 'Net 90', 'credit_days' => 90, 'advance_pct' => 0, 'balance_rule' => BalanceRule::NONE->value, 'is_default' => false],
            ['label' => '50% Advance + balance on delivery', 'credit_days' => 0, 'advance_pct' => 50, 'balance_rule' => BalanceRule::ON_DELIVERY->value, 'is_default' => false],
            ['label' => '30% Advance + balance in 15 days', 'credit_days' => 15, 'advance_pct' => 30, 'balance_rule' => BalanceRule::FIXED_DAYS->value, 'is_default' => false],
        ];
        foreach ($terms as $term) {
            PaymentTerm::query()->updateOrCreate(['label' => $term['label']], $term);
        }

        $fy = config('garrisol.fy_label', '26-27');
        foreach ([
            'SO' => 'Sales order',
            'INVOICE' => 'Tax invoice',
            'CASH_INVOICE' => 'Cash invoice',
            'RECEIPT' => 'Receipt',
            'CN' => 'Credit note',
            'DN' => 'Debit note',
            'GRN' => 'GRN',
            'DISPATCH' => 'Challan',
            'CHALLAN' => 'Delivery challan',
            'SAMPLE' => 'Sample',
        ] as $key => $label) {
            NumberSeries::query()->firstOrCreate(['key' => $key], [
                'label' => $label,
                'prefix' => 'GAR/'.$key.'/'.$fy.'/',
                'fy_label' => $fy,
                'next_number' => 1,
                'pad_length' => 4,
                'reset_rule' => 'yearly',
            ]);
            NumberSeries::query()->where('key', $key)->whereNull('label')->update(['label' => $label, 'reset_rule' => 'yearly']);
        }

        Warehouse::query()->each(function (Warehouse $warehouse) {
            if (blank($warehouse->code)) {
                $warehouse->code = 'WH-'.str_pad((string) $warehouse->id, 2, '0', STR_PAD_LEFT);
                $warehouse->saveQuietly();
            }
            foreach ([
                ['A', 'Saleable', 'Saleable stock'],
                ['Q', 'Quarantine', 'Held back from sale'],
                ['S', 'Samples', 'Sample stock'],
            ] as [$code, $purpose, $notes]) {
                StorageLocation::query()->firstOrCreate(
                    ['warehouse_id' => $warehouse->id, 'bin_code' => $code],
                    [
                        'zone' => $code,
                        'purpose' => $purpose,
                        'capacity_notes' => $notes,
                        'hazard_class' => HazardClass::NONE,
                        'is_active' => true,
                    ],
                );
            }
        });

        $next = 1;
        Supplier::withTrashed()->whereNull('code')->orderBy('id')->each(function (Supplier $supplier) use (&$next) {
            $supplier->code = sprintf('SUP-%04d', $next++);
            $supplier->type = $supplier->type ?? SupplierType::TRADER;
            $supplier->saveQuietly();
        });

        foreach ([
            ['code' => 'A', 'label' => 'Key account', 'rank' => 1, 'sales_min' => 2500000, 'sales_max' => null, 'max_avg_payment_delay_days' => 7, 'max_cheque_bounces' => 0, 'max_overdue_percent' => 10, 'auto_approve_price_variance_pct' => 2, 'auto_approve_credit_breach_pct' => 10, 'auto_approve_credit_period_days' => null],
            ['code' => 'B', 'label' => 'Growth', 'rank' => 2, 'sales_min' => 500000, 'sales_max' => 2499999.99, 'max_avg_payment_delay_days' => 20, 'max_cheque_bounces' => 1, 'max_overdue_percent' => 20, 'auto_approve_price_variance_pct' => 1, 'auto_approve_credit_breach_pct' => null, 'auto_approve_credit_period_days' => null],
            ['code' => 'C', 'label' => 'Standard', 'rank' => 3, 'sales_min' => 0, 'sales_max' => 499999.99, 'max_avg_payment_delay_days' => null, 'max_cheque_bounces' => null, 'max_overdue_percent' => null, 'auto_approve_price_variance_pct' => null, 'auto_approve_credit_breach_pct' => null, 'auto_approve_credit_period_days' => null],
        ] as $grade) {
            CustomerGrade::query()->updateOrCreate(['code' => $grade['code']], $grade + ['is_active' => true]);
        }

        foreach ([
            [OrgUnitType::DEPARTMENT, 'Sales'],
            [OrgUnitType::DESIGNATION, 'Sales Executive'],
            [OrgUnitType::BRANCH, 'Coimbatore HO'],
        ] as [$type, $name]) {
            OrgUnit::query()->updateOrCreate(['type' => $type, 'name' => $name], ['is_active' => true]);
        }

        foreach ([
            ['name' => 'Shade match', 'scoring_type' => ScoringType::RATING_1_5, 'weight_percent' => 30, 'pass_mark' => '4', 'is_mandatory' => true],
            ['name' => 'pH stability', 'scoring_type' => ScoringType::PASS_FAIL, 'weight_percent' => null, 'pass_mark' => 'Pass', 'is_mandatory' => true],
        ] as $parameter) {
            TrialParameter::query()->updateOrCreate(['name' => $parameter['name']], $parameter + ['is_active' => true]);
        }

        Setting::query()->firstOrCreate(['key' => 'sales_visits'], ['value' => ['deadline_hours' => 48, 'reminder_hours' => 6, 'auto_mark_overdue' => true]]);
        Setting::query()->firstOrCreate(['key' => 'inventory_rules'], ['value' => [
            'near_expiry_days' => 60, 'slow_moving_days' => 90, 'sample_no_trial_days' => 7,
            'variance_approval_pct' => 2, 'picking_rule' => 'FEFO',
        ]]);
        Setting::query()->firstOrCreate(['key' => 'customer_rules'], ['value' => [
            'dormant_days' => 90, 'ageing_buckets' => '0-15, 16-30, 31-60, 60+', 'grade_recalc' => 'monthly',
        ]]);
        Setting::query()->firstOrCreate(['key' => 'notification_channels'], ['value' => []]);

        foreach (['hr', 'reports'] as $module) {
            foreach (['view', 'create', 'edit', 'delete', 'approve'] as $action) {
                Permission::findOrCreate("{$module}.{$action}");
            }
        }
        Role::findOrCreate('ADMIN')->givePermissionTo(Permission::query()->where('name', 'like', 'hr.%')->orWhere('name', 'like', 'reports.%')->get());
        Role::findOrCreate('ACCOUNTS')->givePermissionTo('reports.view');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

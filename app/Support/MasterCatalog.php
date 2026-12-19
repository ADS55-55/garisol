<?php

namespace App\Support;

use App\Models\ChemicalGroup;
use App\Models\ExpenseHead;
use App\Models\HsnCode;
use App\Models\LedgerAccount;
use App\Models\Customer;
use App\Models\CustomerGrade;
use App\Models\LeadSource;
use App\Models\NumberSeries;
use App\Models\OrgUnit;
use App\Models\PaymentTerm;
use App\Models\Product;
use App\Models\TrialParameter;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;

class MasterCatalog
{
    /**
     * @return list<array{key:string,group:string,label:string,description:string,icon:string,count_label:string,component:?string}>
     */
    public static function cards(): array
    {
        return [
            self::card('products', 'Products & stock', 'Product Masters', 'Categories, subcategories and products.', 'package', 'products', null),
            self::card('chemgroups', 'Products & stock', 'Chemical Groups', 'Oil-base, water-base and other defined groups.', 'flask-conical', 'groups', 'control.masters.chemical-groups-panel'),
            self::card('uom', 'Products & stock', 'Units of Measure', 'KG, litre, drum and the conversions between them.', 'ruler', 'units', 'control.masters.units-panel'),
            self::card('warehouses', 'Products & stock', 'Warehouses & Locations', 'Warehouses, zones and storage locations.', 'warehouse', 'warehouses', 'control.masters.warehouses-panel'),
            self::card('terms', 'Commercial', 'Payment Terms', 'Advance, credit days and the default term.', 'calendar-clock', 'terms', 'control.masters.payment-terms-panel'),
            self::card('expenses', 'Commercial', 'Sundry expenses', 'Heads for payments that are not against a supplier GRN.', 'receipt', 'heads', 'control.masters.expense-heads-panel'),
            self::card('grading', 'Commercial', 'Customer Grading', 'Grade bands, thresholds and auto-approval rules.', 'award', 'grades', 'control.masters.customer-grades-panel'),
            self::card('customers', 'Commercial', 'Customers', 'Trading accounts and the grade on each one.', 'building-2', 'customers', null),
            self::card('prices', 'Commercial', 'Buyer pricing', 'Base selling price. An order has to sit above this.', 'tag', 'prices', null),
            self::card('series', 'Commercial', 'Numbering Series', 'How document numbers are generated.', 'hash', 'series', 'control.masters.number-series-panel'),
            self::card('leadsources', 'Sales & people', 'Lead Sources', 'Where new leads come from.', 'radar', 'sources', 'control.masters.lead-sources-panel'),
            self::card('org', 'Sales & people', 'Departments & Branches', 'Departments, designations and branches.', 'network', 'units', 'control.masters.org-units-panel'),
            self::card('trials', 'Quality', 'Trial Parameters', 'Checks recorded on a sample trial.', 'list-checks', 'parameters', 'control.masters.trial-parameters-panel'),
            self::card('accounts', 'Accounts', 'Accounts', 'Receivable, payable, purchase, sales, and GST.', 'book-open', 'accounts', 'control.masters.ledger-accounts-panel'),
            self::card('hsn', 'Accounts', 'HSN codes', 'CGST and SGST for the same state. IGST for other states.', 'percent', 'codes', 'control.masters.hsn-codes-panel'),
        ];
    }

    public static function find(string $key): ?array
    {
        foreach (self::cards() as $card) {
            if ($card['key'] === $key) {
                return $card;
            }
        }

        return null;
    }

    public static function url(array $card): string
    {
        if ($card['key'] === 'products') {
            return route('control.masters.products');
        }

        if ($card['key'] === 'customers') {
            return route('control.customers');
        }

        if ($card['key'] === 'prices') {
            return route('control.pricing.buyer');
        }

        return route('control.masters.show', $card['key']);
    }

    public static function count(string $key): int
    {
        return match ($key) {
            'products' => Product::query()->count(),
            'chemgroups' => ChemicalGroup::query()->count(),
            'uom' => UnitOfMeasure::query()->count(),
            'warehouses' => Warehouse::query()->count(),
            'terms' => PaymentTerm::query()->count(),
            'expenses' => ExpenseHead::query()->count(),
            'grading' => CustomerGrade::query()->count(),
            'customers' => Customer::query()->count(),
            'prices' => Product::query()->where('standard_price', '>', 0)->count(),
            'series' => NumberSeries::query()->count(),
            'leadsources' => LeadSource::query()->count(),
            'org' => OrgUnit::query()->count(),
            'trials' => TrialParameter::query()->count(),
            'accounts' => LedgerAccount::query()->count(),
            'hsn' => HsnCode::query()->count(),
            default => 0,
        };
    }

    /**
     * @return array{key:string,group:string,label:string,description:string,icon:string,count_label:string,component:?string}
     */
    private static function card(string $key, string $group, string $label, string $description, string $icon, string $countLabel, ?string $component): array
    {
        return [
            'key' => $key,
            'group' => $group,
            'label' => $label,
            'description' => $description,
            'icon' => $icon,
            'count_label' => $countLabel,
            'component' => $component,
        ];
    }
}

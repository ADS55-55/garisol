<?php

namespace App\Models;

use App\Enums\AccountGroup;

class LedgerAccount extends BusinessModel
{
    protected function casts(): array
    {
        return [
            'group' => AccountGroup::class,
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public static function ensureSystemAccounts(): void
    {
        foreach (self::systemDefinitions() as $account) {
            self::query()->updateOrCreate(
                ['code' => $account['code']],
                $account + ['is_system' => true, 'is_active' => true],
            );
        }

        foreach (self::sampleDefinitions() as $account) {
            self::query()->firstOrCreate(
                ['code' => $account['code']],
                $account + ['is_system' => false, 'is_active' => true],
            );
        }
    }

    /**
     * @return list<array{code:string,name:string,group:AccountGroup,sort_order:int}>
     */
    public static function sampleDefinitions(): array
    {
        return [
            ['code' => 'freight', 'name' => 'Freight', 'group' => AccountGroup::Expense, 'sort_order' => 110],
            ['code' => 'round_off', 'name' => 'Round off', 'group' => AccountGroup::Expense, 'sort_order' => 120],
            ['code' => 'bank_charges', 'name' => 'Bank charges', 'group' => AccountGroup::Expense, 'sort_order' => 130],
            ['code' => 'discount', 'name' => 'Discount', 'group' => AccountGroup::Expense, 'sort_order' => 140],
        ];
    }

    /**
     * @return list<array{code:string,name:string,group:AccountGroup,sort_order:int}>
     */
    public static function systemDefinitions(): array
    {
        return [
            ['code' => 'accounts_receivable', 'name' => 'Accounts receivable', 'group' => AccountGroup::Asset, 'sort_order' => 10],
            ['code' => 'input_cgst', 'name' => 'Input CGST', 'group' => AccountGroup::Asset, 'sort_order' => 20],
            ['code' => 'input_sgst', 'name' => 'Input SGST', 'group' => AccountGroup::Asset, 'sort_order' => 30],
            ['code' => 'input_igst', 'name' => 'Input IGST', 'group' => AccountGroup::Asset, 'sort_order' => 40],
            ['code' => 'accounts_payable', 'name' => 'Accounts payable', 'group' => AccountGroup::Liability, 'sort_order' => 10],
            ['code' => 'output_cgst', 'name' => 'Output CGST', 'group' => AccountGroup::Liability, 'sort_order' => 20],
            ['code' => 'output_sgst', 'name' => 'Output SGST', 'group' => AccountGroup::Liability, 'sort_order' => 30],
            ['code' => 'output_igst', 'name' => 'Output IGST', 'group' => AccountGroup::Liability, 'sort_order' => 40],
            ['code' => 'sales', 'name' => 'Sales', 'group' => AccountGroup::Income, 'sort_order' => 10],
            ['code' => 'purchase', 'name' => 'Purchase', 'group' => AccountGroup::Expense, 'sort_order' => 10],
        ];
    }
}

<?php

namespace App\Enums;

enum AccountGroup: string
{
    case Asset = 'asset';
    case Liability = 'liability';
    case Income = 'income';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::Asset => 'Assets',
            self::Liability => 'Liabilities',
            self::Income => 'Income',
            self::Expense => 'Expenses',
        };
    }

    /**
     * @return list<self>
     */
    public static function inOrder(): array
    {
        return [self::Asset, self::Liability, self::Income, self::Expense];
    }
}

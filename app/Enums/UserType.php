<?php

namespace App\Enums;

enum UserType: string
{
    case ADMIN = 'ADMIN';
    case MANAGEMENT = 'MANAGEMENT';
    case SALES_HEAD = 'SALES_HEAD';
    case IN_HOUSE_SALES = 'IN_HOUSE_SALES';
    case AGENT = 'AGENT';
    case INVENTORY = 'INVENTORY';
    case INVOICING = 'INVOICING';
    case DISPATCH = 'DISPATCH';
    case ACCOUNTS = 'ACCOUNTS';
    case DELIVERY_PERSON = 'DELIVERY_PERSON';
    case HR = 'HR';
    case EMPLOYEE = 'EMPLOYEE';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Admin',
            self::MANAGEMENT => 'Management',
            self::SALES_HEAD => 'Sales Head',
            self::IN_HOUSE_SALES => 'In-House Sales',
            self::AGENT => 'Sales Agent',
            self::INVENTORY => 'Inventory',
            self::INVOICING => 'Invoicing',
            self::DISPATCH => 'Dispatch',
            self::ACCOUNTS => 'Accounts',
            self::DELIVERY_PERSON => 'Delivery Person',
            self::HR => 'HR',
            self::EMPLOYEE => 'Employee',
        };
    }
}

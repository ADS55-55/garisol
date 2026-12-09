<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\SalesOrder;
use Illuminate\Support\Facades\Auth;

class BuyerScope
{
    public static function customer(): Customer
    {
        $buyer = Auth::guard('buyer')->user();
        abort_unless($buyer, 403);

        return $buyer->customer();
    }

    public static function order(int|string $id): SalesOrder
    {
        return SalesOrder::query()
            ->where('customer_id', self::customer()->id)
            ->findOrFail($id);
    }

    public static function invoice(int|string $id): Invoice
    {
        return Invoice::query()
            ->where('customer_id', self::customer()->id)
            ->findOrFail($id);
    }
}

<?php

namespace App\Services;

use App\Enums\CustomerPriceStatus;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Product;
use Illuminate\Support\Carbon;

class PricingService
{
    /**
     * @return array{
     *   effective_price: float,
     *   floor_price: float,
     *   standard_price: float,
     *   special_rate: float|null,
     *   source: string,
     *   customer_price_id: int|null
     * }
     */
    public function effectivePrice(Customer $customer, Product $product, Carbon|string|null $date = null): array
    {
        $on = Carbon::parse($date ?? now())->toDateString();

        $special = CustomerPrice::query()
            ->where('customer_id', $customer->id)
            ->where('product_id', $product->id)
            ->where('status', CustomerPriceStatus::ACTIVE)
            ->whereDate('valid_from', '<=', $on)
            ->where(function ($q) use ($on) {
                $q->whereNull('valid_to')->orWhereDate('valid_to', '>=', $on);
            })
            ->orderByDesc('valid_from')
            ->first();

        $standard = (float) $product->standard_price;
        $floor = (float) $product->floor_price;

        if ($special) {
            return [
                'effective_price' => (float) $special->special_rate,
                'floor_price' => $floor,
                'standard_price' => $standard,
                'special_rate' => (float) $special->special_rate,
                'source' => 'special',
                'customer_price_id' => $special->id,
            ];
        }

        return [
            'effective_price' => $standard,
            'floor_price' => $floor,
            'standard_price' => $standard,
            'special_rate' => null,
            'source' => 'standard',
            'customer_price_id' => null,
        ];
    }
}

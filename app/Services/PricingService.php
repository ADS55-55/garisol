<?php

namespace App\Services;

use App\Enums\CustomerPriceStatus;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\User;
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
        $standard = (float) $product->standard_price;
        $floor = $standard > 0 ? $standard : (float) $product->floor_price;
        $mode = $customer->price_mode ?: 'master';

        $special = null;
        if ($mode !== 'master') {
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
        }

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

    /**
     * @param  array<int|string, mixed>  $rates
     */
    public function applyCustomerRates(Customer $customer, string $mode, array $rates, ?User $by = null): void
    {
        $mode = in_array($mode, ['master', 'master_custom', 'custom'], true) ? $mode : 'master';
        $customer->forceFill(['price_mode' => $mode])->save();

        if ($mode === 'master') {
            return;
        }

        $products = Product::query()->where('is_active', true)->get()->keyBy('id');
        foreach ($rates as $productId => $rate) {
            if ($rate === null || $rate === '') {
                continue;
            }
            $product = $products->get((int) $productId);
            if (! $product) {
                continue;
            }

            CustomerPrice::query()->create([
                'customer_id' => $customer->id,
                'product_id' => $product->id,
                'special_rate' => $rate,
                'valid_from' => now()->toDateString(),
                'valid_to' => null,
                'status' => CustomerPriceStatus::ACTIVE,
                'approved_by_id' => $by?->id,
            ]);
        }
    }

    public function setMasterPrice(Product $product, float $standard, User $by, ?float $floor = null): void
    {
        $before = [
            'standard_price' => (float) $product->standard_price,
            'floor_price' => (float) $product->floor_price,
        ];
        $nextFloor = $floor ?? (float) $product->floor_price;
        $product->forceFill([
            'standard_price' => $standard,
            'floor_price' => $nextFloor,
        ])->save();
        ProductPriceHistory::query()->create([
            'product_id' => $product->id,
            'standard_price' => $standard,
            'floor_price' => $nextFloor,
            'landed_cost' => $product->landed_cost,
            'changed_by' => $by->id,
            'effective_from' => now(),
        ]);
        app(AuditService::class)->log(
            'product.price',
            $product->getMorphClass(),
            $product->id,
            $before,
            ['standard_price' => $standard, 'floor_price' => $nextFloor],
            $by->id,
            module: 'Control',
            entityLabel: $product->item_code ?: $product->name,
        );
    }
}

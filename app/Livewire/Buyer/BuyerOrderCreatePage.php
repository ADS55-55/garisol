<?php

namespace App\Livewire\Buyer;

use App\Models\Product;
use App\Services\CreditService;
use App\Services\OrderService;
use App\Services\PricingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.buyer')]
#[Title('Place order')]
class BuyerOrderCreatePage extends Component
{
    public string $orderDate = '';

    public string $remarks = '';

    public array $lines = [];

    public function mount(): void
    {
        $this->orderDate = now()->toDateString();
        $this->addLine();
    }

    public function addLine(): void
    {
        $this->lines[] = [
            'product_id' => null,
            'qty' => 1,
            'uom' => '',
            'rate' => null,
            'effective_price' => null,
            'gst_rate_pct' => null,
        ];
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
        if ($this->lines === []) {
            $this->addLine();
        }
    }

    public function updatedLines($value, string $key): void
    {
        if (preg_match('/^(\d+)\.product_id$/', $key, $m)) {
            $this->refreshLine((int) $m[1]);
        }
    }

    public function updatedOrderDate(): void
    {
        foreach (array_keys($this->lines) as $i) {
            $this->refreshLine($i);
        }
    }

    protected function refreshLine(int $index): void
    {
        $buyer = Auth::guard('buyer')->user();
        $line = $this->lines[$index] ?? null;
        if (! $line || blank($line['product_id'] ?? null)) {
            return;
        }

        $product = Product::find($line['product_id']);
        if (! $product) {
            return;
        }

        $price = app(PricingService::class)->effectivePrice(
            $buyer->customer(),
            $product,
            $this->orderDate ?: now()->toDateString()
        );

        $this->lines[$index]['uom'] = $product->uom;
        $this->lines[$index]['rate'] = $price['effective_price'];
        $this->lines[$index]['effective_price'] = $price['effective_price'];
        $this->lines[$index]['gst_rate_pct'] = $product->gst_rate_pct;
    }

    public function place(OrderService $orders): void
    {
        $buyer = Auth::guard('buyer')->user();
        $customer = $buyer->customer();

        $payload = [
            'order_date' => $this->orderDate,
            'remarks' => $this->remarks ?: null,
            'lines' => collect($this->lines)
                ->filter(fn ($l) => filled($l['product_id'] ?? null))
                ->map(fn ($l) => [
                    'product_id' => (int) $l['product_id'],
                    'qty' => $l['qty'],
                    'uom' => $l['uom'] ?: null,
                ])
                ->values()
                ->all(),
        ];

        Validator::make($payload, [
            'order_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0'],
            'lines.*.uom' => ['nullable', 'string', 'max:20'],
        ])->validate();

        try {
            $order = $orders->placeForBuyer($customer, $payload);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['lines' => $e->getMessage()]);
        }

        session()->flash('buyer_flash', "Order {$order->so_number} placed — {$order->status->value}.");
        $this->redirect(route('buyer.orders'), navigate: true);
    }

    public function render(CreditService $credit, PricingService $pricing)
    {
        $buyer = Auth::guard('buyer')->user();
        $customer = $buyer->customer();
        $snapshot = $credit->outstanding($customer);
        $products = Product::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'item_code', 'uom', 'gst_rate_pct']);

        $subtotal = 0.0;
        $gst = 0.0;
        foreach ($this->lines as $line) {
            if (blank($line['product_id'] ?? null) || blank($line['rate'] ?? null)) {
                continue;
            }
            $taxable = round(((float) $line['qty']) * ((float) $line['rate']), 2);
            $lineGst = round($taxable * ((float) ($line['gst_rate_pct'] ?? 0)) / 100, 2);
            $subtotal += $taxable;
            $gst += $lineGst;
        }

        return view('livewire.buyer.order-create-page', [
            'buyer' => $buyer,
            'snapshot' => $snapshot,
            'products' => $products,
            'subtotal' => round($subtotal, 2),
            'gst' => round($gst, 2),
            'grand' => round($subtotal + $gst, 2),
        ])->layoutData(['title' => 'Place order']);
    }
}

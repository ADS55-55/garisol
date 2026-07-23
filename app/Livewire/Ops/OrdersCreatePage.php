<?php

namespace App\Livewire\Ops;

use App\Http\Requests\Ops\StoreSalesOrderRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Services\CreditService;
use App\Services\OrderService;
use App\Services\PricingService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('New Sales Order')]
class OrdersCreatePage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'OPS';

    #[Url(as: 'customer')]
    public ?int $customerId = null;

    public string $orderDate = '';

    public string $remarks = '';

    public array $lines = [];

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('create', SalesOrder::class);
        $this->orderDate = now()->toDateString();
        $this->addLine();

        if ($this->customerId) {
            $exists = Customer::query()->ownedBy(auth()->user())->whereKey($this->customerId)->exists();
            if (! $exists) {
                $this->customerId = null;
            }
        }
    }

    public function addLine(): void
    {
        $this->lines[] = [
            'product_id' => null,
            'qty' => 1,
            'uom' => '',
            'rate' => '',
            'effective_price' => null,
            'floor_price' => null,
            'gst_rate_pct' => null,
            'source' => null,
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

    public function updatedCustomerId(): void
    {
        foreach (array_keys($this->lines) as $i) {
            $this->refreshLinePricing($i);
        }
    }

    public function updatedOrderDate(): void
    {
        foreach (array_keys($this->lines) as $i) {
            $this->refreshLinePricing($i);
        }
    }

    public function updatedLines($value, string $key): void
    {
        if (preg_match('/^(\d+)\.product_id$/', $key, $m)) {
            $this->refreshLinePricing((int) $m[1], prefillRate: true);
        }
    }

    protected function refreshLinePricing(int $index, bool $prefillRate = false): void
    {
        $line = $this->lines[$index] ?? null;
        if (! $line || ! $this->customerId || blank($line['product_id'] ?? null)) {
            return;
        }

        $customer = Customer::query()->ownedBy(auth()->user())->find($this->customerId);
        $product = Product::find($line['product_id']);
        if (! $customer || ! $product) {
            return;
        }

        $price = app(PricingService::class)->effectivePrice($customer, $product, $this->orderDate ?: now());

        $this->lines[$index]['effective_price'] = $price['effective_price'];
        $this->lines[$index]['floor_price'] = $price['floor_price'];
        $this->lines[$index]['gst_rate_pct'] = (float) $product->gst_rate_pct;
        $this->lines[$index]['uom'] = $product->uom;
        $this->lines[$index]['source'] = $price['source'];

        if ($prefillRate || blank($this->lines[$index]['rate'])) {
            $this->lines[$index]['rate'] = $price['effective_price'];
        }
    }

    public function place(OrderService $orders): void
    {
        $this->authorize('create', SalesOrder::class);

        $payload = [
            'customer_id' => $this->customerId,
            'order_date' => $this->orderDate,
            'remarks' => $this->remarks ?: null,
            'lines' => collect($this->lines)->map(fn ($l) => [
                'product_id' => $l['product_id'],
                'qty' => $l['qty'],
                'rate' => $l['rate'],
                'uom' => $l['uom'] ?: null,
            ])->all(),
        ];

        $validated = Validator::make($payload, (new StoreSalesOrderRequest)->rules())->validate();

        try {
            $order = $orders->place($validated, auth()->user());
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['customer_id' => $e->getMessage()]);
        }

        session()->flash('status', "Order {$order->so_number} placed — {$order->status->value}.");

        $this->redirect(route('ops.orders.show', $order), navigate: true);
    }

    public function render(CreditService $credit)
    {
        return view('livewire.ops.orders-create-page', $this->createViewData($credit))->layoutData([
            'workspace' => $this->workspace,
            'title' => 'New Sales Order',
        ]);
    }

    protected function createViewData(CreditService $credit): array
    {
        $customers = Customer::query()
            ->ownedBy(auth()->user())
            ->orderBy('name')
            ->get(['id', 'name', 'customer_code', 'state_code', 'credit_limit']);

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'item_code', 'uom', 'gst_rate_pct', 'standard_price', 'floor_price']);

        $customer = $this->customerId
            ? $customers->firstWhere('id', $this->customerId)
            : null;

        $creditInfo = $customer
            ? $credit->outstanding($customer)
            : [
                'outstanding' => 0.0,
                'credit_limit' => 0.0,
                'available_credit' => 0.0,
                'overdue_days' => 0,
            ];

        $companyState = (string) config('garrisol.company.state_code', '33');
        $intraState = $customer && $customer->state_code === $companyState;

        $runningTaxable = 0.0;
        $runningGst = 0.0;
        $lineHints = [];

        foreach ($this->lines as $i => $line) {
            $qty = (float) ($line['qty'] ?? 0);
            $rate = (float) ($line['rate'] ?? 0);
            $gstPct = (float) ($line['gst_rate_pct'] ?? 0);
            $taxable = round($qty * $rate, 2);
            $gst = round($taxable * $gstPct / 100, 2);
            $runningTaxable += $taxable;
            $runningGst += $gst;

            $effective = $line['effective_price'] !== null ? (float) $line['effective_price'] : null;
            $floor = $line['floor_price'] !== null ? (float) $line['floor_price'] : null;
            $belowFloor = $floor !== null && $rate > 0 && $rate < $floor - 0.0001;
            $belowEffective = $effective !== null && $rate > 0 && $rate < $effective - 0.0001;

            $lineHints[$i] = [
                'taxable' => $taxable,
                'gst' => $gst,
                'total' => round($taxable + $gst, 2),
                'cgst' => $intraState ? round($gst / 2, 2) : 0.0,
                'sgst' => $intraState ? round($gst / 2, 2) : 0.0,
                'igst' => $intraState ? 0.0 : $gst,
                'below_floor' => $belowFloor,
                'below_effective' => $belowEffective,
                'needs_approval' => $belowFloor || $belowEffective,
            ];
        }

        $orderTotal = round($runningTaxable + $runningGst, 2);
        $projected = $creditInfo['outstanding'] + $orderTotal;
        $limit = (float) $creditInfo['credit_limit'];
        $usagePct = $limit > 0 ? round(($projected / $limit) * 100, 1) : ($projected > 0 ? 999 : 0);

        $creditTone = 'ok';
        if ($usagePct >= 100) {
            $creditTone = 'danger';
        } elseif ($usagePct >= 90) {
            $creditTone = 'warn';
        }

        return [
            'customers' => $customers,
            'products' => $products,
            'creditInfo' => $creditInfo,
            'orderTotal' => $orderTotal,
            'projected' => $projected,
            'usagePct' => $usagePct,
            'creditTone' => $creditTone,
            'intraState' => $intraState,
            'lineHints' => $lineHints,
            'runningTaxable' => round($runningTaxable, 2),
            'runningGst' => round($runningGst, 2),
        ];
    }
}

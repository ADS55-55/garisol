<?php

namespace App\Livewire\Portal;

use App\Models\Customer;
use App\Services\CreditService;
use App\Services\OrderHoldReasons;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/**
 * Portal new-order entry — reuses OPS create flow with portal layout + redirects.
 */
#[Layout('layouts.portal')]
#[Title('New Order')]
class PortalOrderCreate extends \App\Livewire\Ops\OrdersCreatePage
{
    public string $workspace = 'PORTAL';

    public function mount(): void
    {
        abort_unless(\App\Support\Navigation::isPortalUser(auth()->user()), 403);
        parent::mount();
    }

    public function place(\App\Services\OrderService $orders): void
    {
        $this->authorize('create', \App\Models\SalesOrder::class);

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

        $validated = \Illuminate\Support\Facades\Validator::make(
            $payload,
            (new \App\Http\Requests\Ops\StoreSalesOrderRequest)->rules()
        )->validate();
        if ($this->hasBlockedRates()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'lines' => 'A line is at or below the base selling price. The order cannot be placed.',
            ]);
        }
        $this->assertRatesAboveBase($validated['lines']);

        $customer = Customer::query()->findOrFail($this->customerId);
        $orderTotal = collect($this->lines)->sum(function ($line) {
            $taxable = (float) ($line['qty'] ?? 0) * (float) ($line['rate'] ?? 0);

            return round($taxable + ($taxable * (float) ($line['gst_rate_pct'] ?? 0) / 100), 2);
        });
        $blocks = app(OrderHoldReasons::class)->reasons($customer, (float) $orderTotal);
        if ($blocks !== []) {
            throw \Illuminate\Validation\ValidationException::withMessages(['customer_id' => $blocks]);
        }

        try {
            $order = $orders->place($validated, auth()->user());
        } catch (\InvalidArgumentException $e) {
            throw \Illuminate\Validation\ValidationException::withMessages(['customer_id' => $e->getMessage()]);
        }

        session()->flash(
            'portal_flash',
            "Order {$order->so_number} placed — {$order->status->value}. It appears on Sales Orders."
        );
        $this->redirect(route('portal.orders.show', $order), navigate: true);
    }

    public function render(CreditService $credit)
    {
        $data = $this->createViewData($credit);
        $customer = $this->customerId ? Customer::query()->find($this->customerId) : null;
        $data['blocks'] = $customer ? app(OrderHoldReasons::class)->reasons($customer, (float) $data['orderTotal']) : [];

        return view('livewire.portal.order-create-page', $data)
            ->layout('layouts.portal')
            ->layoutData(['title' => 'New Order']);
    }
}

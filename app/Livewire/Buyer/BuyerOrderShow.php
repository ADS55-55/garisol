<?php

namespace App\Livewire\Buyer;

use App\Enums\DeliveryStatus;
use App\Enums\SalesOrderStatus;
use App\Support\BuyerScope;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.buyer')]
#[Title('Order')]
class BuyerOrderShow extends Component
{
    public int $orderId;

    public function mount(int $order): void
    {
        $this->orderId = $order;
        BuyerScope::order($order);
    }

    public function render()
    {
        $order = BuyerScope::order($this->orderId)->load([
            'lines.product',
            'invoices',
            'dispatches.documents',
        ]);

        return view('livewire.buyer.order-show', [
            'order' => $order,
            'steps' => $this->steps($order),
        ])->layoutData(['title' => $order->so_number]);
    }

    private function steps($order): array
    {
        $pending = $order->status === SalesOrderStatus::PENDING_APPROVAL;
        $approved = ! in_array($order->status, [SalesOrderStatus::DRAFT, SalesOrderStatus::PENDING_APPROVAL, SalesOrderStatus::CANCELLED], true);
        $invoice = $order->invoices->sortBy('invoice_date')->first();
        $dispatch = $order->dispatches->sortBy('dispatch_date')->first();
        $delivered = $order->dispatches->first(fn ($row) => $row->delivery_status === DeliveryStatus::DELIVERED);
        $moving = $order->dispatches->first(fn ($row) => $row->delivery_status === DeliveryStatus::OUT_FOR_DELIVERY);

        return [
            ['label' => 'Placed', 'done' => true, 'when' => $order->order_date?->format('d M Y')],
            ['label' => $pending ? 'Pending approval' : 'Approved', 'done' => $approved || $pending, 'when' => $approved ? $order->updated_at?->timezone('Asia/Kolkata')->format('d M Y') : null],
            ['label' => 'Invoiced', 'done' => (bool) $invoice, 'when' => $invoice?->invoice_number],
            ['label' => 'Dispatched', 'done' => (bool) $dispatch, 'when' => $dispatch?->dispatch_date?->format('d M Y')],
            ['label' => 'Out for delivery', 'done' => (bool) ($moving || $delivered), 'when' => $moving ? 'On the way' : null],
            ['label' => 'Delivered', 'done' => (bool) $delivered, 'when' => $delivered ? trim(($delivered->receiver_name ?: 'Delivered').($delivered->pod_at ? ' · '.$delivered->pod_at->timezone('Asia/Kolkata')->format('d M H:i') : '')) : null],
        ];
    }
}

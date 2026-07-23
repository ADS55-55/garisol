<?php

namespace App\Livewire\Portal;

use App\Models\Customer;
use App\Models\SalesOrder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Collect payment')]
class PortalCollectPaymentPage extends Component
{
    use AuthorizesRequests;

    public Customer $customer;

    public string $orderSearch = '';

    public ?int $selectedOrderId = null;

    public function mount(Customer $customer): void
    {
        abort_unless(\App\Support\Navigation::isPortalUser(auth()->user()), 403);
        $this->authorize('view', $customer);
        $this->customer = $customer;
    }

    public function selectOrder(int $orderId): void
    {
        $order = SalesOrder::query()
            ->where('customer_id', $this->customer->id)
            ->ownedBy(auth()->user())
            ->findOrFail($orderId);
        $this->authorize('view', $order);
        $this->selectedOrderId = $order->id;
    }

    public function render()
    {
        $this->authorize('view', $this->customer);

        $orders = SalesOrder::query()
            ->where('customer_id', $this->customer->id)
            ->ownedBy(auth()->user())
            ->whereNotIn('status', ['CANCELLED', 'DRAFT'])
            ->when($this->orderSearch !== '', function ($q) {
                $term = '%'.$this->orderSearch.'%';
                $q->where('so_number', 'like', $term);
            })
            ->latest('order_date')
            ->limit(20)
            ->get();

        return view('livewire.portal.collect-payment-page', [
            'orders' => $orders,
            'selectedOrder' => $this->selectedOrderId
                ? $orders->firstWhere('id', $this->selectedOrderId)
                    ?? SalesOrder::query()->ownedBy(auth()->user())->find($this->selectedOrderId)
                : null,
        ])->layoutData(['title' => 'Collect payment']);
    }
}

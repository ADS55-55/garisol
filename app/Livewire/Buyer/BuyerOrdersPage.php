<?php

namespace App\Livewire\Buyer;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.buyer')]
#[Title('Orders')]
class BuyerOrdersPage extends Component
{
    use WithPagination;

    public function render()
    {
        $buyer = Auth::guard('buyer')->user();
        $orders = $buyer->salesOrders()
            ->latest('order_date')
            ->paginate(15);

        return view('livewire.buyer.orders-page', [
            'orders' => $orders,
        ])->layoutData(['title' => 'Orders']);
    }
}

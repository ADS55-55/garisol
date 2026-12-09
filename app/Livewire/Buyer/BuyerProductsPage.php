<?php

namespace App\Livewire\Buyer;

use App\Models\Product;
use App\Services\PricingService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.buyer')]
#[Title('Products')]
class BuyerProductsPage extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(PricingService $pricing)
    {
        $buyer = Auth::guard('buyer')->user();
        $customer = $buyer->customer();

        $products = Product::query()
            ->where('is_active', true)
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner
                    ->where('name', 'like', $term)
                    ->orWhere('item_code', 'like', $term));
            })
            ->with(['media', 'documents'])
            ->orderBy('name')
            ->paginate(20);

        $rates = [];
        foreach ($products as $product) {
            $rates[$product->id] = $pricing->effectivePrice($customer, $product);
        }

        return view('livewire.buyer.products-page', [
            'products' => $products,
            'rates' => $rates,
        ])->layoutData(['title' => 'Products']);
    }
}

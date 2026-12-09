<?php

namespace App\Livewire\Crm;

use App\Enums\ApprovalType;
use App\Enums\CustomerPriceStatus;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Product;
use App\Services\ApprovalService;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Price Lists')]
class PriceListsPage extends Component
{
    public string $workspace = 'CRM';

    public string $filter = 'all';

    public string $search = '';

    public bool $showForm = false;

    public array $form = [
        'customer_id' => '',
        'product_id' => '',
        'special_rate' => '',
        'valid_from' => '',
        'valid_to' => '',
        'reason' => '',
    ];

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('customers.view'), 403);
        $this->form['valid_from'] = now()->toDateString();
    }

    public function save(ApprovalService $approvals): void
    {
        abort_unless(auth()->user()->can('customers.edit') || auth()->user()->can('approvals.create'), 403);
        $validated = Validator::make($this->form, [
            'customer_id' => ['required', 'exists:customers,id'],
            'product_id' => ['required', 'exists:products,id'],
            'special_rate' => ['required', 'numeric', 'min:0'],
            'valid_from' => ['required', 'date'],
            'valid_to' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'reason' => ['nullable', 'string', 'max:500'],
        ])->validate();

        $product = Product::query()->findOrFail($validated['product_id']);
        $price = CustomerPrice::query()->create([
            'customer_id' => $validated['customer_id'],
            'product_id' => $product->id,
            'special_rate' => $validated['special_rate'],
            'valid_from' => $validated['valid_from'],
            'valid_to' => $validated['valid_to'] ?: null,
            'status' => CustomerPriceStatus::PENDING,
        ]);
        $belowFloor = (float) $validated['special_rate'] < (float) $product->floor_price;
        $approvals->create(
            ApprovalType::SPECIAL_RATE,
            auth()->user(),
            [
                'customer_price_id' => $price->id,
                'customer_id' => (int) $validated['customer_id'],
                'product_id' => $product->id,
                'special_rate' => $validated['special_rate'],
                'valid_from' => $validated['valid_from'],
                'valid_to' => $validated['valid_to'] ?: null,
                'below_floor' => $belowFloor,
                'floor_price' => $product->floor_price,
                'standard_price' => $product->standard_price,
                'reason' => $validated['reason'] ?? null,
            ],
            [
                'product' => $product->name,
                'risk_summary' => $belowFloor
                    ? 'Special rate is below the floor.'
                    : ($validated['reason'] ?: null),
            ],
            $price,
        );
        $this->flash = 'Special rate submitted for approval.';
        $this->showForm = false;
    }

    public function render()
    {
        $rows = CustomerPrice::query()
            ->with(['customer', 'product'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->whereHas('customer', fn ($c) => $c->where('name', 'like', $term))
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', $term));
            })
            ->latest()
            ->limit(80)
            ->get()
            ->map(function (CustomerPrice $price) {
                $expired = $price->status === CustomerPriceStatus::ACTIVE && $price->valid_to && $price->valid_to->lt(now()->startOfDay());
                $expiring = $price->status === CustomerPriceStatus::ACTIVE && $price->valid_to && ! $expired && $price->valid_to->lte(now()->addDays(30));
                $price->list_state = $expired ? 'expired' : ($expiring ? 'expiring' : strtolower($price->status?->value ?? 'pending'));

                return $price;
            });

        if ($this->filter !== 'all') {
            $rows = $rows->where('list_state', $this->filter === 'pending' ? 'pending' : $this->filter)->values();
        }

        $selectedProduct = $this->form['product_id'] ? Product::query()->find($this->form['product_id']) : null;

        return view('livewire.crm.price-lists-page', [
            'rows' => $rows,
            'customers' => Customer::query()->orderBy('name')->limit(200)->get(['id', 'name']),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->limit(200)->get(['id', 'name', 'standard_price', 'floor_price']),
            'selectedProduct' => $selectedProduct,
            'canRequest' => auth()->user()->can('customers.edit') || auth()->user()->can('approvals.create'),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Price Lists']);
    }
}

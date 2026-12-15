<?php

namespace App\Livewire\Crm;

use App\Enums\ApprovalType;
use App\Enums\CustomerPriceStatus;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerPrice;
use App\Models\Product;
use App\Services\ApprovalService;
use App\Services\AuditService;
use App\Services\PricingService;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Price Lists')]
class PriceListsPage extends Component
{
    use WithPagination;

    public string $workspace = 'CRM';

    #[Url(except: 'master')]
    public string $scope = 'master';

    #[Url(except: 'all')]
    public string $filter = 'all';

    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $editPrice = '';

    public string $editFloor = '';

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
        if (! in_array($this->scope, ['master', 'customers'], true)) {
            $this->scope = 'master';
        }
        $this->form['valid_from'] = now()->toDateString();
    }

    public function updatedScope(): void
    {
        $this->filter = 'all';
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function setCategory(string $id): void
    {
        $this->category = $id;
        $this->resetPage();
    }

    public function editMaster(int $productId): void
    {
        abort_unless($this->canEditMaster(), 403);
        $product = Product::query()->findOrFail($productId);
        $this->editingId = $product->id;
        $this->editPrice = (string) $product->standard_price;
        $this->editFloor = (string) $product->floor_price;
        $this->resetErrorBag();
    }

    public function saveMaster(PricingService $pricing): void
    {
        abort_unless($this->canEditMaster(), 403);
        $product = Product::query()->findOrFail($this->editingId);
        $validated = Validator::make([
            'standard_price' => $this->editPrice,
            'floor_price' => $this->editFloor,
        ], [
            'standard_price' => ['required', 'numeric', 'min:0'],
            'floor_price' => ['required', 'numeric', 'min:0'],
        ])->validate();
        $pricing->setMasterPrice($product, (float) $validated['standard_price'], auth()->user(), (float) $validated['floor_price']);
        $this->editingId = null;
        $this->flash = $product->name.' now uses '.format_inr($validated['standard_price']).' as the master rate.';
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
        $buyer = Customer::query()->findOrFail($validated['customer_id']);
        $current = app(PricingService::class)->effectivePrice($buyer, $product);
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
                'current_rate' => $current['effective_price'],
                'product_name' => $product->name,
                'item_code' => $product->item_code,
                'customer_name' => $buyer->name,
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

    public function setCustomerMode(int $customerId, string $mode): void
    {
        abort_unless(auth()->user()->can('customers.edit'), 403);
        abort_unless(in_array($mode, ['master', 'master_custom', 'custom'], true), 422);
        $customer = Customer::query()->findOrFail($customerId);
        $before = $customer->price_mode ?: 'master';
        if ($before === $mode) {
            return;
        }
        $customer->forceFill(['price_mode' => $mode])->save();
        app(AuditService::class)->log(
            'customer.price_mode',
            $customer->getMorphClass(),
            $customer->id,
            ['price_mode' => $before],
            ['price_mode' => $mode],
            auth()->id(),
            module: 'CRM',
            entityLabel: $customer->customer_code,
        );
    }

    public function render()
    {
        $base = Product::query()
            ->where('is_active', true)
            ->when($this->category !== '', fn ($q) => $q->where('category_id', $this->category))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)->orWhere('item_code', 'like', $term);
                });
            });

        $total = (clone $base)->count();
        $priced = (clone $base)->where('standard_price', '>', 0)->count();

        $page = (clone $base)
            ->with(['category', 'subCategory'])
            ->when($this->filter === 'priced', fn ($q) => $q->where('standard_price', '>', 0))
            ->when($this->filter === 'attention', fn ($q) => $q->where(function ($inner) {
                $inner->whereNull('standard_price')->orWhere('standard_price', '<=', 0);
            }))
            ->orderBy('name')
            ->paginate(9);

        $customers = Customer::query()
            ->with(['prices' => fn ($q) => $q->where('status', CustomerPriceStatus::ACTIVE)->with('product')])
            ->when($this->search !== '' && $this->scope === 'customers', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('name')
            ->limit(80)
            ->get();

        $selectedProduct = $this->form['product_id'] ? Product::query()->find($this->form['product_id']) : null;

        return view('livewire.crm.price-lists-page', [
            'products' => $page,
            'totalCount' => $total,
            'pricedCount' => $priced,
            'attentionCount' => $total - $priced,
            'categories' => Category::query()
                ->withCount(['products as products_count' => fn ($q) => $q->where('is_active', true)])
                ->orderBy('name')
                ->get(),
            'editing' => $this->editingId ? Product::query()->with('category')->find($this->editingId) : null,
            'customers' => $customers,
            'customerChoices' => Customer::query()->orderBy('name')->limit(200)->get(['id', 'name']),
            'productChoices' => Product::query()->where('is_active', true)->orderBy('name')->limit(200)->get(['id', 'name', 'standard_price', 'floor_price']),
            'selectedProduct' => $selectedProduct,
            'canRequest' => auth()->user()->can('customers.edit') || auth()->user()->can('approvals.create'),
            'canEditMaster' => $this->canEditMaster(),
            'modeCounts' => [
                'master' => Customer::query()->where('price_mode', 'master')->count(),
                'master_custom' => Customer::query()->where('price_mode', 'master_custom')->count(),
                'custom' => Customer::query()->where('price_mode', 'custom')->count(),
            ],
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Price Lists']);
    }

    private function canEditMaster(): bool
    {
        $user = auth()->user();

        return $user->can('masters.edit') || $user->can('customers.edit');
    }
}

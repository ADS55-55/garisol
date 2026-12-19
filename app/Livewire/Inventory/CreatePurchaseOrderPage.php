<?php

namespace App\Livewire\Inventory;

use App\Models\Product;
use App\Models\ProductPackSize;
use App\Models\Supplier;
use App\Services\PurchaseOrderService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Create purchase order')]
class CreatePurchaseOrderPage extends Component
{
    public string $workspace = 'INVENTORY';

    public ?int $supplierId = null;

    public string $poDate = '';

    public string $expectedOn = '';

    public string $remarks = '';

    /** @var list<array<string, mixed>> */
    public array $lines = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->can('inventory.create'), 403);
        $this->poDate = now()->toDateString();
        $this->lines = [$this->blankLine()];
    }

    public function addLine(): void
    {
        $this->lines[] = $this->blankLine();
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
        if ($this->lines === []) {
            $this->lines = [$this->blankLine()];
        }
    }

    public function updatedLines($value, string $key): void
    {
        if (! str_contains($key, '.')) {
            return;
        }
        [$index, $field] = explode('.', $key, 2);
        $index = (int) $index;
        if (! isset($this->lines[$index])) {
            return;
        }
        if ($field === 'product_id') {
            $this->lines[$index]['pack_size_id'] = '';
            $this->lines[$index]['pack_count'] = '';
            $this->lines[$index]['custom_label'] = '';
            $this->lines[$index]['custom_qty'] = '';
            $this->lines[$index]['qty'] = '';
        }
        if (in_array($field, ['product_id', 'pack_size_id', 'pack_count', 'custom_qty'], true)) {
            $this->syncQty($index);
        }
    }

    public function save(PurchaseOrderService $orders): void
    {
        abort_unless(auth()->user()->can('inventory.create'), 403);
        foreach ($this->lines as $index => $line) {
            $this->syncQty($index);
        }

        $this->validate([
            'supplierId' => ['required', 'exists:suppliers,id'],
            'poDate' => ['required', 'date'],
            'expectedOn' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'exists:products,id'],
            'lines.*.pack_size_id' => ['required'],
            'lines.*.pack_count' => ['required', 'numeric', 'gt:0'],
            'lines.*.custom_qty' => ['required_if:lines.*.pack_size_id,custom', 'nullable', 'numeric', 'gt:0'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0'],
            'lines.*.rate' => ['required', 'numeric', 'gt:0'],
        ], [
            'supplierId.required' => 'Choose a supplier.',
            'lines.*.product_id.required' => 'Choose a material.',
            'lines.*.pack_size_id.required' => 'Choose the packing.',
            'lines.*.pack_count.required' => 'Enter how many packs.',
            'lines.*.custom_qty.required_if' => 'Enter how much is in each pack.',
            'lines.*.qty.required' => 'Packing has to add up to a quantity.',
            'lines.*.rate.required' => 'Enter the rate.',
        ]);

        try {
            $order = $orders->create([
                'supplier_id' => $this->supplierId,
                'po_date' => $this->poDate,
                'expected_on' => $this->expectedOn,
                'remarks' => $this->remarks,
                'lines' => $this->lines,
            ], auth()->user());
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['lines' => $e->getMessage()]);
        }

        session()->flash('status', $order->po_number.' created.');
        $this->redirect(route('inv.purchase-orders', ['status' => 'pending']), navigate: true);
    }

    public function render()
    {
        return view('livewire.inventory.create-purchase-order-page', [
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(),
            'products' => Product::query()->with(['packSizes', 'unit'])->where('is_active', true)->orderBy('name')->limit(400)->get(),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Create purchase order',
        ]);
    }

    private function blankLine(): array
    {
        return [
            'product_id' => '',
            'pack_size_id' => '',
            'pack_count' => '',
            'custom_label' => '',
            'custom_qty' => '',
            'custom_unit' => 'kg',
            'qty' => '',
            'rate' => '',
        ];
    }

    private function syncQty(int $index): void
    {
        $line = $this->lines[$index];
        $count = (float) ($line['pack_count'] ?? 0);
        $each = 0.0;
        $choice = (string) ($line['pack_size_id'] ?? '');
        if ($choice === 'custom') {
            $each = (float) ($line['custom_qty'] ?? 0);
        } elseif ($choice !== '' && ctype_digit($choice)) {
            $each = (float) (ProductPackSize::query()->whereKey((int) $choice)->value('quantity') ?? 0);
        }
        $qty = ($count > 0 && $each > 0) ? round($count * $each, 3) : 0;
        $this->lines[$index]['qty'] = $qty > 0
            ? rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.')
            : '';
    }
}

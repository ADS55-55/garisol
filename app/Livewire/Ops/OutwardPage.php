<?php

namespace App\Livewire\Ops;

use App\Enums\StockMovementType;
use App\Http\Requests\Ops\StoreManualIssueRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Outward / Issue')]
class OutwardPage extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public string $workspace = 'OPS';

    #[Url]
    public string $tab = 'auto';

    public array $form = [];

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('inventory.view'), 403);
        $this->resetForm();
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->resetPage();
    }

    public function updatedFormProductId($value): void
    {
        $this->form['batch_id'] = null;
    }

    public function save(StockService $stock): void
    {
        abort_unless(auth()->user()->can('inventory.create'), 403);
        $validated = Validator::make($this->form, (new StoreManualIssueRequest)->rules())->validate();

        $batch = StockBatch::findOrFail($validated['batch_id']);
        abort_unless((int) $batch->product_id === (int) $validated['product_id'], 422);

        $customer = ! empty($validated['customer_id']) ? Customer::find($validated['customer_id']) : null;

        $stock->postMovement(
            $batch,
            StockMovementType::from($validated['type']),
            $validated['qty'],
            auth()->user(),
            $customer,
            $validated['reason'],
        );

        $this->flash = 'Issue posted.';
        $this->resetForm();
    }

    public function render(StockService $stock)
    {
        $monthStart = now()->startOfMonth();
        $samples = StockMovement::query()
            ->where('type', StockMovementType::SAMPLE_ISSUE)
            ->where('created_at', '>=', $monthStart)
            ->with('batch')
            ->get();

        $sampleQty = (float) $samples->sum('qty');
        $sampleValue = $samples->sum(fn ($m) => (float) $m->qty * (float) ($m->batch?->unit_cost ?? 0));

        $auto = collect();
        $manual = collect();

        if ($this->tab === 'auto') {
            $auto = StockMovement::query()
                ->with(['product', 'batch', 'by'])
                ->where('type', StockMovementType::DISPATCH)
                ->latest('created_at')
                ->paginate($this->perPage);
        } else {
            $manual = StockMovement::query()
                ->with(['product', 'batch', 'by', 'refEntity'])
                ->whereIn('type', [StockMovementType::SAMPLE_ISSUE, StockMovementType::INTERNAL_ISSUE])
                ->latest('created_at')
                ->paginate($this->perPage);
        }

        $batches = ! empty($this->form['product_id'])
            ? $stock->fefoBatches((int) $this->form['product_id'])
            : collect();

        return view('livewire.ops.outward-page', [
            'auto' => $auto,
            'manual' => $manual,
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'customers' => Customer::orderBy('name')->limit(200)->get(),
            'batches' => $batches,
            'sampleCount' => $samples->count(),
            'sampleQty' => $sampleQty,
            'sampleValue' => $sampleValue,
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Outward / Issue']);
    }

    private function resetForm(): void
    {
        $this->form = [
            'type' => StockMovementType::SAMPLE_ISSUE->value,
            'product_id' => null,
            'batch_id' => null,
            'qty' => '',
            'reason' => '',
            'customer_id' => null,
        ];
    }
}

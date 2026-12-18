<?php

namespace App\Livewire\Ops;

use App\Enums\StockMovementType;
use App\Http\Requests\Ops\StoreManualIssueRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sample;
use App\Models\SampleVersion;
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

    public string $workspace = 'INVENTORY';

    #[Url]
    public string $tab = 'all';

    public bool $showForm = false;

    public bool $createSample = true;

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

        $batch = StockBatch::with('product.unit')->findOrFail($validated['batch_id']);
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

        if ($validated['type'] === StockMovementType::SAMPLE_ISSUE->value && $this->createSample) {
            $year = now()->format('y');
            $seq = Sample::query()->where('sample_no', 'like', 'SMP-'.$year.'-%')->count() + 1;
            $sample = Sample::create([
                'sample_no' => sprintf('SMP-%s-%04d', $year, $seq),
                'direction' => 'issued',
                'source' => 'stock_issue',
                'product_id' => $batch->product_id,
                'product_name' => $batch->product?->name ?? 'Sample',
                'batch_id' => $batch->id,
                'customer_id' => $customer?->id,
                'customer_name' => $customer?->name,
                'salesperson_name' => auth()->user()->name,
                'qty' => $validated['qty'],
                'unit' => $batch->product?->unit?->code ?? 'kg',
                'status' => 'issued',
                'sample_given' => true,
                'sample_given_at' => now(),
                'version_label' => 'V1',
                'created_by' => auth()->id(),
            ]);
            SampleVersion::create([
                'sample_id' => $sample->id,
                'label' => 'V1',
                'party' => $customer?->name,
                'created_by' => auth()->id(),
            ]);
            $this->flash = 'Issue posted. '.$sample->sample_no.' is on the sample board.';
        } else {
            $this->flash = 'Issue posted.';
        }

        $this->showForm = false;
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

        $movements = StockMovement::query()
            ->with(['product', 'batch', 'by', 'refEntity'])
            ->when(in_array($this->tab, ['auto', 'dispatch'], true), fn ($q) => $q->where('type', StockMovementType::DISPATCH))
            ->when($this->tab === 'sample', fn ($q) => $q->where('type', StockMovementType::SAMPLE_ISSUE))
            ->when($this->tab === 'internal', fn ($q) => $q->where('type', StockMovementType::INTERNAL_ISSUE))
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner->where('note', 'like', $term)
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', $term)->orWhere('item_code', 'like', $term))
                    ->orWhereHas('batch', fn ($b) => $b->where('batch_no', 'like', $term)));
            })
            ->latest('created_at')
            ->paginate($this->perPage);

        $internal = StockMovement::query()->where('type', StockMovementType::INTERNAL_ISSUE)->where('created_at', '>=', $monthStart);
        $dispatched = StockMovement::query()->where('type', StockMovementType::DISPATCH)->where('created_at', '>=', $monthStart);

        $batches = ! empty($this->form['product_id'])
            ? $stock->fefoBatches((int) $this->form['product_id'])
            : collect();

        return view('livewire.ops.outward-page', [
            'movements' => $movements,
            'products' => Product::where('is_active', true)->with('unit')->orderBy('name')->get(),
            'customers' => Customer::orderBy('name')->limit(200)->get(),
            'batches' => $batches,
            'sampleCount' => $samples->count(),
            'sampleQty' => $sampleQty,
            'sampleValue' => $sampleValue,
            'internalCount' => (clone $internal)->count(),
            'internalQty' => (float) (clone $internal)->sum('qty'),
            'dispatchedQty' => (float) (clone $dispatched)->sum('qty'),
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

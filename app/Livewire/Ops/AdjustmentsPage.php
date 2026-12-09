<?php

namespace App\Livewire\Ops;

use App\Enums\ApprovalType;
use App\Enums\StockBatchStatus;
use App\Http\Requests\Ops\StoreAdjustmentRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\ApprovalRequest;
use App\Models\StockBatch;
use App\Models\StockVariance;
use App\Services\AdjustmentService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Stock Adjustments')]
class AdjustmentsPage extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public string $workspace = 'INVENTORY';

    public string $panel = 'count';

    public ?int $batchId = null;

    public string $countedQty = '';

    public string $note = '';

    public string $flash = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('inventory.view'), 403);
    }

    public function selectBatch(int $id): void
    {
        $batch = StockBatch::with('product')->findOrFail($id);
        $this->batchId = $batch->id;
        $this->countedQty = (string) $batch->qty_available;
        $this->note = '';
    }

    public function save(AdjustmentService $adjustments): void
    {
        abort_unless(auth()->user()->can('inventory.create') || auth()->user()->can('inventory.edit'), 403);

        $payload = [
            'batch_id' => $this->batchId,
            'counted_qty' => $this->countedQty,
            'note' => $this->note,
        ];
        Validator::make($payload, (new StoreAdjustmentRequest)->rules())->validate();

        $batch = StockBatch::findOrFail($this->batchId);
        $result = $adjustments->countBatch($batch, (float) $this->countedQty, $this->note, auth()->user());

        if ($result['status'] === 'PENDING_APPROVAL') {
            $this->flash = "Variance requires approval #{$result['approval_id']} (>5% or >₹10,000). Not posted yet.";
        } else {
            $this->flash = 'Adjustment posted — movement and variance register updated.';
        }

        $this->batchId = null;
        $this->countedQty = '';
        $this->note = '';
    }

    public function render()
    {
        $batches = StockBatch::query()
            ->with(['product', 'location.warehouse'])
            ->where('status', StockBatchStatus::AVAILABLE)
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($inner) => $inner->where('batch_no', 'like', $term)
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', $term)->orWhere('item_code', 'like', $term)));
            })
            ->orderBy('batch_no')
            ->paginate($this->perPage);

        $variances = StockVariance::query()
            ->with(['product', 'batch', 'countedBy'])
            ->latest()
            ->limit(40)
            ->get();

        $writeOffs = ApprovalRequest::query()
            ->where('type', ApprovalType::STOCK_WRITEOFF)
            ->latest()
            ->limit(30)
            ->get();

        $selected = $this->batchId ? StockBatch::with('product')->find($this->batchId) : null;

        return view('livewire.ops.adjustments-page', compact('batches', 'variances', 'selected', 'writeOffs'))
            ->layoutData(['workspace' => $this->workspace, 'title' => 'Adjustments']);
    }
}

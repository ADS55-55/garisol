<?php

namespace App\Livewire\Ops;

use App\Enums\SalesOrderStatus;
use App\Http\Requests\Ops\StoreDispatchRequest;
use App\Models\Dispatch;
use App\Models\SalesOrder;
use App\Models\StockBatch;
use App\Services\DispatchService;
use App\Services\StockService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Create Dispatch')]
class DispatchCreatePage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'OPS';

    public SalesOrder $order;

    public string $dispatch_date = '';

    public string $vehicle_no = '';

    public string $eway_bill_no = '';

    public string $driver_name = '';

    public string $transporter = '';

    public string $driver_phone = '';

    public string $dispatched_at = '';

    public string $delivery_priority = 'normal';

    /** @var list<array{so_line_id:int,product_label:string,ordered:float,remaining:float,available:float,qty:float|string,allocations:list<array>}> */
    public array $lines = [];

    public string $flash = '';

    public function mount(SalesOrder $order, DispatchService $dispatch): void
    {
        $this->authorize('create', Dispatch::class);

        if (! in_array($order->status, [SalesOrderStatus::APPROVED, SalesOrderStatus::PARTIALLY_DISPATCHED, SalesOrderStatus::INVOICED], true)) {
            abort(422, 'Order is not dispatchable.');
        }

        $this->order = $order->load(['customer', 'lines.product', 'lines.dispatchLines']);
        $this->dispatch_date = now()->toDateString();
        $this->rebuildLines($dispatch);
    }

    public function rebuildLines(DispatchService $dispatch): void
    {
        $this->lines = [];

        foreach ($this->order->lines as $soLine) {
            $remaining = $dispatch->dispatchableQty($soLine);
            if ($remaining <= 0.0001) {
                continue;
            }

            $available = $dispatch->availableQty((int) $soLine->product_id);
            $qty = min($remaining, $available);
            $allocations = $qty > 0
                ? collect($dispatch->suggestFefo((int) $soLine->product_id, $qty))->map(fn ($a) => [
                    'batch_id' => $a['batch_id'],
                    'batch_no' => $a['batch_no'],
                    'qty' => $a['qty'],
                    'expiry_date' => $a['expiry_date'],
                    'location' => $a['location'],
                    'fefo' => true,
                    'override_reason' => '',
                ])->all()
                : [];

            $this->lines[] = [
                'so_line_id' => $soLine->id,
                'product_id' => $soLine->product_id,
                'product_label' => ($soLine->product?->item_code ?? '').' — '.($soLine->product?->name ?? ''),
                'uom' => $soLine->uom,
                'ordered' => (float) $soLine->qty,
                'remaining' => $remaining,
                'available' => $available,
                'qty' => $qty,
                'allocations' => $allocations,
            ];
        }
    }

    public function updatedLines($value, string $key): void
    {
        if (preg_match('/^(\d+)\.qty$/', $key, $m)) {
            $this->reallocateLine((int) $m[1]);

            return;
        }

        if (preg_match('/^(\d+)\.allocations\.(\d+)\.batch_id$/', $key, $m)) {
            $li = (int) $m[1];
            $ai = (int) $m[2];
            $batch = StockBatch::with('location.warehouse')->find($value);
            if ($batch) {
                $this->lines[$li]['allocations'][$ai]['batch_no'] = $batch->batch_no;
                $this->lines[$li]['allocations'][$ai]['expiry_date'] = $batch->expiry_date?->toDateString();
                $this->lines[$li]['allocations'][$ai]['location'] = trim(($batch->location?->warehouse?->name ?? '').' / '.($batch->location?->bin_code ?? ''), ' /');
            }
            $this->lines[$li]['allocations'][$ai]['fefo'] = false;
        }
    }

    public function reallocateLine(int $index): void
    {
        $line = $this->lines[$index] ?? null;
        if (! $line) {
            return;
        }

        $remaining = (float) $line['remaining'];
        $available = (float) $line['available'];
        $qty = min($remaining, $available, max(0, (float) ($line['qty'] ?? 0)));
        $this->lines[$index]['qty'] = $qty;

        $suggestions = app(DispatchService::class)->suggestFefo((int) $line['product_id'], $qty);
        $this->lines[$index]['allocations'] = collect($suggestions)->map(fn ($a) => [
            'batch_id' => $a['batch_id'],
            'batch_no' => $a['batch_no'],
            'qty' => $a['qty'],
            'expiry_date' => $a['expiry_date'],
            'location' => $a['location'],
            'fefo' => true,
            'override_reason' => '',
        ])->all();
    }

    public function addAllocation(int $lineIndex, StockService $stock): void
    {
        $line = $this->lines[$lineIndex] ?? null;
        if (! $line) {
            return;
        }

        $batches = $stock->fefoBatches((int) $line['product_id']);
        $first = $batches->first();
        if (! $first) {
            return;
        }

        $this->lines[$lineIndex]['allocations'][] = [
            'batch_id' => $first->id,
            'batch_no' => $first->batch_no,
            'qty' => 0,
            'expiry_date' => $first->expiry_date?->toDateString(),
            'location' => trim(($first->location?->warehouse?->name ?? '').' / '.($first->location?->bin_code ?? ''), ' /'),
            'fefo' => false,
            'override_reason' => '',
        ];
    }

    public function removeAllocation(int $lineIndex, int $allocIndex): void
    {
        unset($this->lines[$lineIndex]['allocations'][$allocIndex]);
        $this->lines[$lineIndex]['allocations'] = array_values($this->lines[$lineIndex]['allocations']);
    }

    public function save(DispatchService $dispatch): void
    {
        $this->authorize('create', Dispatch::class);

        $flatLines = [];
        foreach ($this->lines as $i => $line) {
            $lineQty = 0.0;
            foreach ($line['allocations'] as $a) {
                $q = (float) ($a['qty'] ?? 0);
                if ($q <= 0) {
                    continue;
                }
                $lineQty += $q;
                $flatLines[] = [
                    'so_line_id' => $line['so_line_id'],
                    'batch_id' => $a['batch_id'],
                    'qty' => $q,
                    'override_reason' => $a['override_reason'] ?? null,
                ];
            }
            if ($lineQty > (float) $line['remaining'] + 0.0001) {
                throw ValidationException::withMessages([
                    "lines.$i.qty" => 'Allocated qty exceeds remaining on SO line.',
                ]);
            }
        }

        if ($flatLines === []) {
            throw ValidationException::withMessages(['lines' => 'Allocate at least one quantity to dispatch.']);
        }

        $payload = [
            'dispatch_date' => $this->dispatch_date,
            'vehicle_no' => $this->vehicle_no ?: null,
            'eway_bill_no' => $this->eway_bill_no ?: null,
            'driver_name' => $this->driver_name ?: null,
            'transporter' => $this->transporter ?: null,
            'driver_phone' => $this->driver_phone ?: null,
            'dispatched_at' => $this->dispatched_at ?: null,
            'delivery_priority' => $this->delivery_priority ?: null,
            'lines' => $flatLines,
        ];

        $validated = Validator::make($payload, (new StoreDispatchRequest)->rules())->validate();

        try {
            $created = $dispatch->create($this->order, $validated, auth()->user());
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            throw ValidationException::withMessages(['lines' => $e->getMessage()]);
        }

        session()->flash('status', "Dispatch {$created->dispatch_number} posted.");

        $this->redirect(route('ops.dispatch.challan', $created), navigate: false);
    }

    public function render(StockService $stock)
    {
        $batchOptions = [];
        foreach ($this->lines as $line) {
            $batchOptions[$line['so_line_id']] = $stock->fefoBatches((int) $line['product_id']);
        }

        return view('livewire.ops.dispatch-create-page', [
            'batchOptions' => $batchOptions,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Dispatch '.$this->order->so_number,
        ]);
    }
}

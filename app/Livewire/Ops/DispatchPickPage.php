<?php

namespace App\Livewire\Ops;

use App\Enums\DispatchStatus;
use App\Models\Dispatch;
use App\Models\SalesOrder;
use App\Services\DispatchService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Create Dispatch')]
class DispatchPickPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'OPS';

    #[Url(as: 'view', except: 'home')]
    public string $pane = 'home';

    #[Url]
    public string $q = '';

    #[Url(as: 'customer', except: '')]
    public string $logCustomer = '';

    #[Url(as: 'vehicle', except: '')]
    public string $logVehicle = '';

    #[Url(as: 'from', except: '')]
    public string $logFrom = '';

    #[Url(as: 'to', except: '')]
    public string $logTo = '';

    public ?int $postedId = null;

    public string $postedNumber = '';

    public ?int $selectedId = null;

    public string $orderNumber = '';

    public string $vehicle_no = '';

    public string $eway_bill_no = '';

    public string $driver_name = '';

    public string $driver_phone = '';

    public string $transporter = '';

    public string $dispatch_date = '';

    public string $dispatched_at = '';

    public function mount(): void
    {
        $this->authorize('create', Dispatch::class);
        if (! in_array($this->pane, ['home', 'form', 'log'], true)) {
            $this->pane = 'home';
        }
        if ($this->pane === 'form') {
            $this->prepareForm();
        }
    }

    public function updatedPane(): void
    {
        if ($this->pane === 'form') {
            $this->prepareForm();
        }
    }

    public function updatedSelectedId($value): void
    {
        $order = $value ? SalesOrder::query()->find($value) : null;
        $this->orderNumber = $order?->so_number ?? '';
        $this->resetErrorBag('order');
    }

    public function updatedOrderNumber(): void
    {
        $number = trim($this->orderNumber);
        if ($number === '') {
            return;
        }
        $order = app(DispatchService::class)->queueQuery()
            ->where('so_number', $number)
            ->first();
        if ($order) {
            $this->selectedId = $order->id;
            $this->resetErrorBag('order');
        }
    }

    public function sendSelected(DispatchService $dispatch): void
    {
        if (! $this->selectedId) {
            throw ValidationException::withMessages([
                'order' => 'Choose an order, or enter the order number.',
            ]);
        }

        $this->validate([
            'vehicle_no' => ['required', 'string', 'max:40'],
            'eway_bill_no' => ['required', 'string', 'max:40'],
            'driver_name' => ['required', 'string', 'max:120'],
            'driver_phone' => ['required', 'string', 'max:30'],
            'transporter' => ['required', 'string', 'max:120'],
            'dispatch_date' => ['required', 'date'],
            'dispatched_at' => ['required', 'date'],
        ]);

        $this->send($this->selectedId, $dispatch);
    }

    public function send(int $orderId, DispatchService $dispatch): void
    {
        $this->authorize('create', Dispatch::class);

        $order = SalesOrder::query()->with(['lines.product', 'lines.dispatchLines'])->findOrFail($orderId);

        $lines = [];
        foreach ($order->lines as $line) {
            $remaining = $dispatch->dispatchableQty($line);
            $available = $dispatch->availableQty((int) $line->product_id);
            $qty = min($remaining, $available);
            if ($qty <= 0.0001) {
                continue;
            }
            foreach ($dispatch->suggestFefo((int) $line->product_id, $qty, $line->batch_id ? (int) $line->batch_id : null) as $allocation) {
                $lines[] = [
                    'so_line_id' => $line->id,
                    'batch_id' => $allocation['batch_id'],
                    'qty' => $allocation['qty'],
                ];
            }
        }

        if ($lines === []) {
            throw ValidationException::withMessages([
                'order' => 'Nothing in stock is ready to leave for this order.',
            ]);
        }

        try {
            $created = $dispatch->create($order, [
                'dispatch_date' => $this->dispatch_date,
                'vehicle_no' => $this->vehicle_no,
                'eway_bill_no' => $this->eway_bill_no,
                'driver_name' => $this->driver_name,
                'driver_phone' => $this->driver_phone,
                'transporter' => $this->transporter,
                'dispatched_at' => $this->dispatched_at,
                'lines' => $lines,
            ], auth()->user());
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            throw ValidationException::withMessages(['order' => $e->getMessage()]);
        }

        $this->postedId = null;
        $this->postedNumber = $created->dispatch_number;
        $this->selectedId = null;
        $this->orderNumber = '';
        $this->vehicle_no = '';
        $this->eway_bill_no = '';
        $this->driver_name = '';
        $this->driver_phone = '';
        $this->transporter = '';
        $this->dispatch_date = '';
        $this->dispatched_at = '';
        $this->pane = 'home';
    }

    private function prepareForm(): void
    {
        if ($this->dispatch_date === '') {
            $this->dispatch_date = now()->toDateString();
        }
        if ($this->dispatched_at === '') {
            $this->dispatched_at = now()->timezone('Asia/Kolkata')->format('Y-m-d\TH:i');
        }
        if ($this->selectedId) {
            return;
        }
        $first = app(DispatchService::class)->queueQuery()
            ->orderByRaw('dispatch_rank is null')
            ->orderBy('dispatch_rank')
            ->orderBy('order_date')
            ->orderBy('id')
            ->first();
        if ($first) {
            $this->selectedId = $first->id;
            $this->orderNumber = $first->so_number;
        }
    }

    public function render(DispatchService $dispatch)
    {
        $log = Dispatch::query()
            ->with(['salesOrder.customer'])
            ->where('status', DispatchStatus::POSTED)
            ->when($this->logCustomer !== '', fn ($query) => $query->whereHas('salesOrder.customer', fn ($c) => $c->where('name', 'like', '%'.$this->logCustomer.'%')->orWhere('customer_code', 'like', '%'.$this->logCustomer.'%')))
            ->when($this->logVehicle !== '', fn ($query) => $query->where('vehicle_no', 'like', '%'.$this->logVehicle.'%'))
            ->when($this->logFrom !== '', fn ($query) => $query->whereDate('dispatch_date', '>=', $this->logFrom))
            ->when($this->logTo !== '', fn ($query) => $query->whereDate('dispatch_date', '<=', $this->logTo))
            ->latest('id')
            ->limit(30)
            ->get();

        $orders = $this->pane === 'form'
            ? $dispatch->queueQuery()
            ->when($this->q !== '', function ($query) {
                $query->where(function ($inner) {
                    $inner->where('so_number', 'like', '%'.$this->q.'%')
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', '%'.$this->q.'%')->orWhere('customer_code', 'like', '%'.$this->q.'%'));
                });
            })
            ->orderByRaw('dispatch_rank is null')
            ->orderBy('dispatch_rank')
            ->orderBy('order_date')
            ->orderBy('id')
            ->limit(40)
            ->get()
            : collect();

        if ($this->pane === 'form') {
            $orders = $orders
            ->map(function (SalesOrder $order) use ($dispatch) {
                return [
                    'order' => $order,
                    'fulfillment' => $dispatch->orderFulfillment($order),
                ];
            });
        }

        $selectedRow = $orders->first(fn ($row) => (int) $row['order']->id === (int) $this->selectedId);

        return view('livewire.ops.dispatch-pick-page', [
            'orders' => $orders,
            'selected' => is_array($selectedRow) ? $selectedRow['order'] : null,
            'selectedId' => $this->selectedId,
            'posted' => $this->postedId ? Dispatch::query()->find($this->postedId) : null,
            'log' => $log,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Dispatch',
            'hideBreadcrumb' => true,
        ]);
    }
}

<?php

namespace App\Livewire\Ops;

use App\Enums\DispatchStatus;
use App\Enums\UserType;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Dispatch;
use App\Models\SalesOrder;
use App\Models\Sample;
use App\Services\DispatchService;
use App\Services\SampleRequestService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.garrisol')]
#[Title('Dispatch Queue')]
class DispatchQueuePage extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public string $workspace = 'OPS';

    #[Url]
    public string $q = '';

    /** waiting | dispatched */
    #[Url]
    public string $filter = 'waiting';

    public function mount(): void
    {
        $this->authorize('viewAny', Dispatch::class);
        $this->perPage = 20;
        if (! in_array($this->filter, ['waiting', 'dispatched'], true)) {
            $this->filter = 'waiting';
        }
        if (! $this->scopesToOwnOrders(auth()->user())) {
            $this->ensureRanks();
        }
    }

    public function setFilter(string $filter): void
    {
        if (! in_array($filter, ['waiting', 'dispatched'], true)) {
            return;
        }
        $this->filter = $filter;
        $this->resetPage();
    }

    public function updatedQ(): void
    {
        $this->resetPage();
    }

    public function setRank(int $orderId, $rank): void
    {
        $this->authorize('viewAny', Dispatch::class);

        $rank = max(1, (int) $rank);
        $items = $this->queued()->get()->values();
        $current = $items->search(fn (SalesOrder $order) => (int) $order->id === $orderId);
        if ($current === false) {
            return;
        }

        $moved = $items->pull($current);
        $items = $items->values();
        $to = min($items->count(), $rank - 1);
        $items->splice($to, 0, [$moved]);

        foreach ($items->values() as $index => $order) {
            if ((int) $order->dispatch_rank !== $index + 1) {
                $order->update(['dispatch_rank' => $index + 1]);
            }
        }
    }

    public function sendSample(int $sampleId, SampleRequestService $samples): void
    {
        $this->authorize('create', Dispatch::class);
        $sample = Sample::query()->findOrFail($sampleId);
        $samples->dispatch($sample, auth()->user());

        $this->redirect(route('ops.sample-note', $sample), navigate: false);
    }

    public function render(DispatchService $dispatch)
    {
        $this->perPage = 20;
        $rows = $this->queued()->get();

        $ready = 0;
        $short = 0;
        $enriched = $rows->map(function (SalesOrder $order) use ($dispatch, &$ready, &$short) {
            $fulfillment = $dispatch->orderFulfillment($order);
            $isShort = $fulfillment['backorder'] > 0.0001 || $fulfillment['available'] + 0.0001 < $fulfillment['remaining'];
            if ($isShort) {
                $short++;
            } elseif ($fulfillment['remaining'] > 0.0001) {
                $ready++;
            }

            return [
                'order' => $order,
                'fulfillment' => $fulfillment,
                'short' => $isShort,
            ];
        });

        $samples = Sample::query()
            ->with(['product', 'customer', 'lead'])
            ->whereNull('dispatched_at')
            ->whereIn('status', ['pending_approval', 'sent_back', 'issued'])
            ->when($this->q !== '', function ($query) {
                $like = '%'.$this->q.'%';
                $query->where(fn ($inner) => $inner
                    ->where('sample_no', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('product_name', 'like', $like));
            })
            ->latest('id')
            ->get()
            ->map(function (Sample $sample) {
                return [
                    'kind' => 'sample',
                    'sample' => $sample,
                    'short' => false,
                    'ready' => $sample->status === 'issued',
                ];
            });

        $enriched = $enriched->map(fn ($row) => $row + ['kind' => 'order']);
        $ready += $samples->where('ready', true)->count();
        $allCount = $rows->count() + $samples->count();
        $enriched = $enriched->concat($samples)->values();

        if ($this->filter === 'dispatched') {
            $enriched = $this->dispatchedRows();
        }

        $page = $this->getPage();
        $slice = $enriched->slice(($page - 1) * 20, 20)->values();
        $orders = new LengthAwarePaginator(
            $slice,
            $enriched->count(),
            20,
            $page,
            ['path' => route('ops.dispatch'), 'query' => ['q' => $this->q, 'filter' => $this->filter]],
        );

        return view('livewire.ops.dispatch-queue-page', [
            'orders' => $orders,
            'counts' => [
                'all' => $allCount,
                'ready' => $ready,
                'short' => $short,
            ],
            'kpis' => [
                ['key' => 'all', 'label' => 'To send', 'tone' => 'all', 'icon' => 'list-ordered', 'foot' => 'Still in the factory'],
                ['key' => 'ready', 'label' => 'Can send', 'tone' => 'active', 'icon' => 'truck', 'foot' => 'Warehouse has enough'],
                ['key' => 'short', 'label' => 'Need stock', 'tone' => 'hold', 'icon' => 'triangle-alert', 'foot' => 'Warehouse is short'],
            ],
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Dispatch Queue',
        ]);
    }

    private function dispatchedRows()
    {
        $user = auth()->user();
        $like = '%'.$this->q.'%';

        $shipments = Dispatch::query()
            ->with(['salesOrder.customer', 'lines'])
            ->where('status', '!=', DispatchStatus::CANCELLED)
            ->when($this->scopesToOwnOrders($user), fn ($query) => $query->whereHas('salesOrder', fn ($order) => $order->ownedBy($user)))
            ->when($this->q !== '', function ($query) use ($like) {
                $query->where(function ($inner) use ($like) {
                    $inner->where('dispatch_number', 'like', $like)
                        ->orWhereHas('salesOrder', function ($order) use ($like) {
                            $order->where('so_number', 'like', $like)
                                ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $like)->orWhere('customer_code', 'like', $like));
                        });
                });
            })
            ->get()
            ->map(function (Dispatch $shipment) {
                return [
                    'kind' => 'shipment',
                    'dispatch' => $shipment,
                    'when' => $shipment->dispatch_date,
                ];
            });

        $samples = Sample::query()
            ->with(['product'])
            ->whereNotNull('dispatched_at')
            ->when($this->scopesToOwnOrders($user), fn ($query) => $query->where('created_by', $user->id))
            ->when($this->q !== '', function ($query) use ($like) {
                $query->where(fn ($inner) => $inner
                    ->where('sample_no', 'like', $like)
                    ->orWhere('delivery_note_no', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('product_name', 'like', $like));
            })
            ->get()
            ->map(fn (Sample $sample) => [
                'kind' => 'sample-sent',
                'sample' => $sample,
                'when' => $sample->dispatched_at,
            ]);

        return $shipments->concat($samples)->sortByDesc(fn ($row) => $row['when']?->timestamp ?? 0)->values();
    }

    private function queued()
    {
        $user = auth()->user();

        return app(DispatchService::class)->queueQuery()
            ->when($this->scopesToOwnOrders($user), fn ($query) => $query->ownedBy($user))
            ->when($this->q !== '', function ($query) {
                $query->where(function ($inner) {
                    $inner->where('so_number', 'like', '%'.$this->q.'%')
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', '%'.$this->q.'%')->orWhere('customer_code', 'like', '%'.$this->q.'%'));
                });
            })
            ->orderByRaw('dispatch_rank is null')
            ->orderBy('dispatch_rank')
            ->orderBy('order_date')
            ->orderBy('id');
    }

    private function ensureRanks(): void
    {
        $orders = app(DispatchService::class)->queueQuery()
            ->orderByRaw('dispatch_rank is null')
            ->orderBy('dispatch_rank')
            ->orderBy('order_date')
            ->orderBy('id')
            ->get();

        if ($orders->contains(fn (SalesOrder $order) => $order->dispatch_rank === null)) {
            foreach ($orders->values() as $index => $order) {
                $order->update(['dispatch_rank' => $index + 1]);
            }
        }
    }

    protected function scopesToOwnOrders($user): bool
    {
        if ($user->can('dispatch.create')) {
            return false;
        }

        return ! in_array($user->user_type, [
            UserType::ADMIN,
            UserType::SALES_HEAD,
            UserType::ACCOUNTS,
        ], true);
    }
}

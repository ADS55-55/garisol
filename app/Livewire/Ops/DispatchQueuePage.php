<?php

namespace App\Livewire\Ops;

use App\Enums\UserType;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Dispatch;
use App\Models\SalesOrder;
use App\Services\DispatchService;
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

    /** all | ready | short */
    #[Url]
    public string $filter = 'all';

    public function mount(): void
    {
        $this->authorize('viewAny', Dispatch::class);
        $this->perPage = 20;
        if (! $this->scopesToOwnOrders(auth()->user())) {
            $this->ensureRanks();
        }
    }

    public function setFilter(string $filter): void
    {
        if (! in_array($filter, ['all', 'ready', 'short'], true)) {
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

        if ($this->filter === 'ready') {
            $enriched = $enriched->filter(fn ($row) => ! $row['short'])->values();
        } elseif ($this->filter === 'short') {
            $enriched = $enriched->filter(fn ($row) => $row['short'])->values();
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
                'all' => $rows->count(),
                'ready' => $ready,
                'short' => $short,
            ],
            'kpis' => [
                ['key' => 'all', 'label' => 'Waiting', 'tone' => 'all', 'icon' => 'list-ordered', 'foot' => 'Still to leave'],
                ['key' => 'ready', 'label' => 'Ready', 'tone' => 'active', 'icon' => 'truck', 'foot' => 'Stock covers the bill'],
                ['key' => 'short', 'label' => 'Short', 'tone' => 'hold', 'icon' => 'triangle-alert', 'foot' => 'Stock is short'],
            ],
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Dispatch Queue',
        ]);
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

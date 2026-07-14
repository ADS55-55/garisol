<section class="portal-pad">
    <div class="gr-between" style="margin-bottom:12px">
        <h1 class="gr-heading" style="font-size:22px;margin:0">My orders</h1>
        @can('create', App\Models\SalesOrder::class)
            <a href="{{ route('portal.orders.create') }}" class="gr-btn primary">+ New</a>
        @endcan
    </div>
    <input type="search" class="gr-input" style="margin-bottom:12px" placeholder="Search SO or customer…" wire:model.live.debounce.300ms="search">

    <div class="portal-list">
        @forelse ($orders as $order)
            <a href="{{ route('portal.orders.show', $order) }}" class="portal-card-link">
                <div class="gr-between">
                    <div>
                        <div class="gr-mono">{{ $order->so_number }}</div>
                        <div style="font-weight:600">{{ $order->customer?->name }}</div>
                    </div>
                    <span class="gr-pill {{ $order->status === \App\Enums\SalesOrderStatus::PENDING_APPROVAL ? 'warn' : '' }}">{{ $order->status?->value }}</span>
                </div>
                <div class="gr-between" style="margin-top:10px">
                    <x-order-stepper :order="$order" />
                    <span class="gr-mono">{{ format_inr($order->grand_total) }}</span>
                </div>
                @if (!empty($blockReasons[$order->id]))
                    <div class="gr-inline-banner" style="margin-top:10px">{{ $blockReasons[$order->id] }}</div>
                @endif
            </a>
        @empty
            <x-empty-state title="No orders yet" body="Place a sales order to see it here." icon="file-text" />
        @endforelse
    </div>
    <x-data-table-pagination :paginator="$orders" />
</section>

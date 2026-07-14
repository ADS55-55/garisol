<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <h1 class="gr-heading">Sales Orders</h1>
            <p class="gr-subheading">Scoped to your ownership. Hard-blocked orders wait on approvals.</p>
        </div>
        @can('create', App\Models\SalesOrder::class)
            <a href="{{ route('ops.orders.create') }}" class="gr-btn primary">+ New Order</a>
        @endcan
    </div>

    <div class="gr-between" style="margin-bottom:12px;flex-wrap:wrap;gap:10px">
        <div style="flex:1;min-width:220px">
            <input type="search" class="gr-input" style="max-width:280px" placeholder="Search SO or customer…" wire:model.live.debounce.300ms="search">
        </div>
        <div class="gr-row">
            <select class="gr-input sm" style="width:180px" wire:model.live="statusFilter">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->value }}</option>
                @endforeach
            </select>
            <select class="gr-input sm" style="width:90px" wire:model.live="perPage">
                <option value="10">10</option>
                <option value="15">15</option>
                <option value="25">25</option>
                <option value="50">50</option>
            </select>
        </div>
    </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('so_number')">SO #</th>
                    <th>Customer</th>
                    <th class="gr-sortable" wire:click="sortBy('order_date')">Date</th>
                    <th>Owner</th>
                    <th>Progress</th>
                    <th class="gr-sortable" wire:click="sortBy('status')">Status</th>
                    <th class="gr-sortable" wire:click="sortBy('grand_total')">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr wire:key="so-{{ $order->id }}">
                        <td class="gr-mono">
                            <a href="{{ route('ops.orders.show', $order) }}" style="color:var(--green-light)">{{ $order->so_number }}</a>
                        </td>
                        <td>
                            <a href="{{ route('crm.customers.show', $order->customer) }}" style="color:var(--text);text-decoration:none;font-weight:600">{{ $order->customer?->name }}</a>
                            <div class="gr-mono gr-quiet" style="font-size:11px">{{ $order->customer?->customer_code }}</div>
                        </td>
                        <td>{{ $order->order_date?->format('d M Y') }}</td>
                        <td><span class="gr-pill info">{{ $order->owner?->name }}</span></td>
                        <td><x-order-stepper :order="$order" /></td>
                        <td>
                            <span class="gr-pill {{ $order->status === \App\Enums\SalesOrderStatus::PENDING_APPROVAL ? 'warn' : ($order->status === \App\Enums\SalesOrderStatus::CANCELLED ? 'danger' : '') }}">
                                {{ $order->status?->value }}
                            </span>
                        </td>
                        <td class="gr-mono">{{ format_inr($order->grand_total) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="gr-muted">No orders yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$orders" />
</section>

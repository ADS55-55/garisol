<section class="gr-content so-page">
    <div class="so-head">
        <div>
            <h1 class="gr-heading" style="margin:0">Sales Orders</h1>
            <p class="gr-subheading" style="margin:6px 0 0">Every placed order lands here. Hard-blocked ones wait on approvals.</p>
        </div>
        @can('create', App\Models\SalesOrder::class)
            <a href="{{ route('ops.orders.create') }}" class="gr-btn primary so-new-btn">
                <i data-lucide="plus"></i> New order
            </a>
        @endcan
    </div>

    <div class="leads-kpi-grid so-kpi-grid">
        @foreach ($statusOptions as $option)
            @php
                $active = $activeStatus === $option['key'];
                $url = $option['key'] === 'all'
                    ? route('ops.orders')
                    : route('ops.orders', ['status' => $option['key']]);
            @endphp
            <a href="{{ $url }}" class="leads-kpi {{ $active ? 'is-active' : '' }} tone-{{ $option['tone'] }}" wire:navigate>
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">{{ $option['label'] }}</span>
                    <span class="leads-kpi-icon"><i data-lucide="{{ $option['icon'] }}"></i></span>
                </div>
                <div class="leads-kpi-value">{{ number_format($counts[$option['key']] ?? 0) }}</div>
                <div class="leads-kpi-foot">{{ $active ? 'Showing now' : $option['foot'] }}</div>
            </a>
        @endforeach
    </div>

    <div class="leads-toolbar so-toolbar">
        <div class="leads-filter-row">
            @foreach ($statusOptions as $option)
                @php
                    $url = $option['key'] === 'all'
                        ? route('ops.orders')
                        : route('ops.orders', ['status' => $option['key']]);
                @endphp
                <a
                    href="{{ $url }}"
                    class="leads-filter-btn {{ $activeStatus === $option['key'] ? 'is-active' : '' }}"
                    wire:navigate
                >{{ $option['label'] }}</a>
            @endforeach
        </div>

        <div class="leads-search-wrap">
            <i data-lucide="search"></i>
            <input
                type="search"
                class="leads-search"
                placeholder="Search SO # or company…"
                wire:model.live.debounce.300ms="search"
            >
        </div>
    </div>

    <div class="gr-table-wrap so-table-wrap">
        <table class="gr-table so-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('so_number')">SO</th>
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
                    @php
                        $statusTone = match ($order->status) {
                            \App\Enums\SalesOrderStatus::PENDING_APPROVAL => 'hold',
                            \App\Enums\SalesOrderStatus::INVOICED, \App\Enums\SalesOrderStatus::CLOSED => 'active',
                            \App\Enums\SalesOrderStatus::CANCELLED => 'blacklist',
                            default => 'all',
                        };
                        $statusLabel = str_replace('_', ' ', $order->status?->value ?? '—');
                    @endphp
                    <tr
                        wire:key="so-{{ $order->id }}"
                        class="so-row"
                        onclick="window.location='{{ route('ops.orders.show', $order) }}'"
                    >
                        <td class="gr-mono">
                            <a href="{{ route('ops.orders.show', $order) }}" class="so-code" onclick="event.stopPropagation()">{{ $order->so_number }}</a>
                        </td>
                        <td>
                            <div class="so-customer">{{ $order->customer?->name ?? '—' }}</div>
                            <div class="gr-mono gr-quiet" style="font-size:11px">{{ $order->customer?->customer_code }}</div>
                        </td>
                        <td>{{ $order->order_date?->format('d M Y') }}</td>
                        <td><span class="cust-owner">{{ $order->owner?->name ?? '—' }}</span></td>
                        <td><x-order-stepper :order="$order" /></td>
                        <td><span class="cust-status tone-{{ $statusTone }}">{{ $statusLabel }}</span></td>
                        <td class="cust-money">{{ format_inr($order->grand_total) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="cust-empty">
                            No orders
                            @if ($activeStatus !== 'all')
                                in this view
                            @endif
                            @if ($search !== '')
                                matching “{{ $search }}”
                            @endif.
                            Agent-placed orders from the portal also appear here.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-data-table-pagination :paginator="$orders" />
</section>

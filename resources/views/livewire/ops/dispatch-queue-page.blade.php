<section class="gr-content so-page">
    @if (session('status'))
        <div class="gr-flash">{{ session('status') }}</div>
    @endif

    <div class="leads-kpi-grid so-kpi-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))">
        @foreach ($kpis as $option)
            <button type="button" class="leads-kpi {{ $filter === $option['key'] ? 'is-active' : '' }} tone-{{ $option['tone'] }}" style="font:inherit" wire:click="setFilter('{{ $option['key'] }}')">
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">{{ $option['label'] }}</span>
                    <span class="leads-kpi-icon"><i data-lucide="{{ $option['icon'] }}"></i></span>
                </div>
                <div class="leads-kpi-value">{{ number_format($counts[$option['key']] ?? 0) }}</div>
                <div class="leads-kpi-foot">{{ $filter === $option['key'] ? 'Showing now' : $option['foot'] }}</div>
            </button>
        @endforeach
    </div>

    <div class="iq-filter-slot">
        <div></div>
        <div class="leads-filter-row">
            @foreach ($kpis as $option)
                <button type="button" class="leads-filter-btn {{ $filter === $option['key'] ? 'is-active' : '' }}" wire:click="setFilter('{{ $option['key'] }}')">{{ $option['label'] }}</button>
            @endforeach
        </div>
    </div>

    <div class="iv-list-bar">
        <div class="leads-search-wrap">
            <i data-lucide="search"></i>
            <input type="search" class="leads-search" placeholder="Search order or customer…" wire:model.live.debounce.300ms="q">
        </div>
        @can('create', App\Models\Dispatch::class)
            <a class="gr-btn primary" href="{{ route('ops.dispatch.pick') }}" wire:navigate>Create dispatch</a>
        @else
            <span></span>
        @endcan
        <span></span>
    </div>

    <div class="gr-table-wrap so-table-wrap">
        <table class="gr-table so-table">
            <thead>
                <tr>
                    <th style="width:88px">Order</th>
                    <th>SO #</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th class="num">Left</th>
                    <th class="num">Stock</th>
                    <th>Cover</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $row)
                    @php
                        $order = $row['order'];
                        $f = $row['fulfillment'];
                    @endphp
                    <tr wire:key="dq-{{ $order->id }}">
                        <td>
                            <input class="gr-input" type="number" min="1" value="{{ $order->dispatch_rank }}"
                                   wire:change="setRank({{ $order->id }}, $event.target.value)"
                                   style="width:64px;text-align:center" aria-label="Queue position for {{ $order->so_number }}">
                        </td>
                        <td>
                            <a href="{{ route('ops.orders.show', $order) }}" class="so-code" wire:navigate>{{ $order->so_number }}</a>
                        </td>
                        <td>
                            <div class="so-customer">{{ $order->customer?->name }}</div>
                            <div class="gr-mono gr-quiet" style="font-size:11px">{{ $order->customer?->customer_code }}</div>
                        </td>
                        <td>{{ $order->order_date?->format('d M Y') }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format($f['remaining'], 3, '.', ''), '0'), '.') }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format($f['available'], 3, '.', ''), '0'), '.') }}</td>
                        <td>
                            @if ($row['short'])
                                <span class="cust-status tone-hold">Short</span>
                            @else
                                <span class="cust-status tone-active">Ready</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="gr-empty">Nothing waiting to leave the factory.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="gr-pagination">{{ $orders->links() }}</div>
</section>

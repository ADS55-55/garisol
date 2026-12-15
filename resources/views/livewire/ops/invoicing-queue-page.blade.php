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

    <div class="gr-table-wrap so-table-wrap">
        <table class="gr-table so-table">
            <thead>
                <tr>
                    <th>SO</th>
                    <th>Customer</th>
                    <th>Invoiced</th>
                    <th>Left</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($cards as $card)
                    @php
                        $order = $card['order'];
                        $open = $card['pending_qty'] > 0
                            ? route('ops.invoicing.order', $order)
                            : route('ops.orders.show', $order);
                        $label = $card['state'] === 'invoiced' ? 'Fully done' : ($card['state'] === 'partial' ? 'Partially done' : 'Yet to invoice');
                        $tone = $card['state'] === 'invoiced' ? 'active' : ($card['state'] === 'partial' ? 'hold' : 'all');
                    @endphp
                    <tr class="so-row" wire:key="iq-{{ $order->id }}" onclick="window.location='{{ $open }}'">
                        <td class="gr-mono">
                            <a href="{{ $open }}" class="so-code" onclick="event.stopPropagation()">{{ $order->so_number }}</a>
                        </td>
                        <td>
                            <div class="so-customer">{{ $order->customer?->name ?? '—' }}</div>
                            @if ($order->invoices->isNotEmpty())
                                <div class="gr-quiet" style="font-size:11px">{{ $order->invoices->pluck('invoice_number')->join(' · ') }}</div>
                            @endif
                        </td>
                        <td>{{ rtrim(rtrim(number_format($card['invoiced_qty'], 3, '.', ''), '0'), '.') }} of {{ rtrim(rtrim(number_format($card['ordered_qty'], 3, '.', ''), '0'), '.') }}</td>
                        <td>{{ rtrim(rtrim(number_format($card['pending_qty'], 3, '.', ''), '0'), '.') }}</td>
                        <td><span class="cust-status tone-{{ $tone }}">{{ $label }}</span></td>
                        <td onclick="event.stopPropagation()">
                            @if ($canCreate && $card['pending_qty'] > 0)
                                <a href="{{ route('ops.invoicing.order', $order) }}" class="gr-btn sm primary">Create invoice</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="cust-empty">Nothing in this view.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

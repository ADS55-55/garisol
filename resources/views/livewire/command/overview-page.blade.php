<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Good {{ $greeting }}, {{ $firstName }}.</h1>
            <p>Live numbers across sales, collections, stock and the team. {{ $figures['label'] }}. Click a card to open the list behind it.</p>
        </div>
        <x-cmd-period :period="$period" />
    </div>
    <x-cmd-links :reads="['OPS orders', 'ACCTS receipts', 'INV stock', 'CRM visits']" :acts="['Approvals', 'Action Inbox']" />

    @php
        $cards = [
            ['Booked', format_inr($figures['booked']), $figures['label'], gated_route('orders.view', 'ops.orders')],
            ['Billed', format_inr($figures['billed']), $figures['label'], gated_route('invoices.view', 'ops.invoices')],
            ['Collected', format_inr($figures['collected']), $figures['label'], gated_route('accounts.view', 'accounts.receipts')],
            ['Outstanding', format_inr($figures['outstanding']), 'Open invoices', gated_route('accounts.view', 'accounts.receivables')],
            ['Overdue 60+', format_inr($figures['overdue60']), 'Of current outstanding', gated_route('accounts.view', 'accounts.receivables')],
            ['Pending approvals', number_format($figures['pending']), $figures['escalated'].' escalated', gated_route('approvals.view', 'command.approvals')],
            ['Stock value', format_inr($figures['stock_value']), 'Saleable, unit cost', gated_route('inventory.view', 'inv.stock')],
            ['Low stock', number_format($figures['low_stock']), 'Below reorder', gated_route('inventory.view', 'inv.stock', ['belowReorder' => 1])],
            ['Near expiry', number_format($figures['near_expiry']), 'Within the settings window', gated_route('inventory.view', 'inv.alerts')],
            ['New customers', number_format($figures['new_customers']), $figures['label'], gated_route('customers.view', 'crm.customers')],
            ['Target achievement', $figures['target'].'%', 'Booked, this month', gated_route('targets.view', 'command.performance')],
            ['Reports submitted late', number_format($figures['reports_late']), $figures['label'], gated_route('visits.view', 'crm.visit-reports')],
        ];
    @endphp
    <div class="inv-kpis">
        @foreach ($cards as [$label, $value, $hint, $url])
            @if ($url)
                <a href="{{ $url }}" class="gr-card inv-kpi" style="text-decoration:none;color:inherit">
            @else
                <div class="gr-card inv-kpi">
            @endif
                <div class="gr-kpi-label">{{ $label }}</div>
                <div class="gr-kpi-value">{{ $value }}</div>
                <div class="gr-quiet">{{ $hint }}</div>
            @if ($url)
                </a>
            @else
                </div>
            @endif
        @endforeach
    </div>

    <div class="inv-split">
        <div class="gr-card">
            <h3>Booked vs billed vs collected · 6 months <a class="cmd-drill" href="{{ route('command.sales-analysis') }}">Sales analysis</a></h3>
            <x-chart
                id="cmd-trend"
                type="bar"
                :labels="$trend['labels']"
                :show-legend="true"
                :show-y="true"
                :height="220"
                :options="['scales' => ['x' => ['stacked' => false], 'y' => ['stacked' => false]]]"
                :datasets="[
                    ['label' => 'Booked', 'data' => $trend['booked'], 'backgroundColor' => '#1f7a4d'],
                    ['label' => 'Billed', 'data' => $trend['billed'], 'backgroundColor' => '#a78bfa'],
                    ['label' => 'Collected', 'data' => $trend['collected'], 'backgroundColor' => '#4f8cff'],
                ]"
            />
        </div>
        <div class="gr-card">
            <h3>Receivables ageing <a class="cmd-drill" href="{{ route('command.collections') }}">Collections</a></h3>
            @php $total = max(1, $ageingTotal); $colors = ['var(--ok)', 'var(--warning)', 'var(--info)', 'var(--danger)']; @endphp
            <div class="ac-stack">
                @foreach ($ageing['values'] as $i => $amount)
                    <i style="width:{{ ($amount / $total) * 100 }}%;background:{{ $colors[$i] ?? 'var(--muted)' }}"></i>
                @endforeach
            </div>
            <div style="margin-top:12px">
                @foreach ($ageing['labels'] as $i => $label)
                    <x-cmd-bar
                        :label="$label"
                        :value="$ageing['values'][$i]"
                        :max="max($ageing['values'] ?: [1])"
                        :href="gated_route('accounts.view', 'accounts.receivables')"
                    />
                @endforeach
            </div>
        </div>
    </div>

    <div class="cmd-section">Needs you now <a class="cmd-drill" href="{{ route('command.inbox') }}">Open Action Inbox</a></div>
    <div class="cmd-inbox">
        @forelse ($inbox as $item)
            <div class="cmd-row">
                <div>
                    <b>{{ $item['label'] }}</b>
                    <small>{{ $item['detail'] }}</small>
                </div>
                @if (empty($item['permission']) || auth()->user()?->can($item['permission']))
                    <a class="gr-btn sm" href="{{ $item['url'] }}">Open</a>
                @endif
            </div>
        @empty
            <div class="cmd-row"><div><b>Nothing is waiting.</b><small>Approvals, overdue invoices, follow-ups and stock alerts land here.</small></div></div>
        @endforelse
    </div>
</section>

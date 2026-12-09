<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Sales Analysis</h1>
            <p>Where the sales come from. {{ $figures['label'] }}. Each bar opens the list behind it. @can('reports.view')<a href="{{ route('reports.show', ['key' => 's6', 'period' => $period]) }}">Open report</a>@endcan</p>
        </div>
        <x-cmd-period :period="$period" />
    </div>
    <x-cmd-links :reads="['OPS orders and invoices', 'CRM customers', 'Users']" :acts="[]" />

    <div class="inv-kpis" style="grid-template-columns:repeat(3,minmax(0,1fr));margin-bottom:14px">
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">This month billed</div><div class="gr-kpi-value">{{ format_inr($compare['this']) }}</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Month on month</div><div class="gr-kpi-value">{{ format_inr($compare['this'] - $compare['last']) }}</div><div class="gr-quiet">Against {{ format_inr($compare['last']) }} last month</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Year on year</div><div class="gr-kpi-value">{{ format_inr($compare['this'] - $compare['year']) }}</div><div class="gr-quiet">Against {{ format_inr($compare['year']) }} last year</div></div>
    </div>

    <div class="gr-card" style="margin-bottom:14px">
        <h3>Booked vs billed vs collected</h3>
        <x-chart
            id="sales-trend"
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

    @php
        $maxOf = function ($rows, $key = 'value') {
            $max = 0;
            foreach ($rows as $row) {
                $max = max($max, (float) (is_array($row) ? $row[$key] : $row->{$key}));
            }
            return max($max, 1);
        };
    @endphp
    <div class="cmd-grid">
        <div class="gr-card">
            <h3>By category</h3>
            @forelse ($categories as $row)
                <x-cmd-bar :label="$row->name ?: 'Uncategorised'" :value="$row->value" :max="$maxOf($categories)" :href="gated_route('orders.view', 'ops.orders')" />
            @empty
                <p class="gr-quiet">No booked lines in this period.</p>
            @endforelse
        </div>
        <div class="gr-card">
            <h3>By product</h3>
            @forelse ($products as $row)
                <x-cmd-bar :label="$row->name" :value="$row->value" :max="$maxOf($products)" :href="gated_route('orders.view', 'ops.orders')" />
            @empty
                <p class="gr-quiet">No booked lines in this period.</p>
            @endforelse
        </div>
        <div class="gr-card">
            <h3>By customer</h3>
            @forelse ($customers as $row)
                <x-cmd-bar :label="$row['name']" :value="$row['billed']" :max="$maxOf($customers, 'billed')" :href="gated_route('customers.view', 'crm.customers.show', ['customer' => $row['customer_id']])" />
            @empty
                <p class="gr-quiet">No invoices in this period.</p>
            @endforelse
        </div>
        <div class="gr-card">
            <h3>By salesperson</h3>
            @foreach ($team as $card)
                <x-cmd-bar :label="$card->name ?: 'Unassigned'" :value="$card->value" :max="max(1, $team->max('value'))" :href="auth()->user()?->can('orders.view') ? route('ops.orders') : null" />
            @endforeach
        </div>
        <div class="gr-card">
            <h3>By territory</h3>
            @forelse ($territories as $row)
                <x-cmd-bar :label="$row->name ?: 'Unassigned'" :value="$row->value" :max="$maxOf($territories)" :href="gated_route('orders.view', 'ops.orders')" />
            @empty
                <p class="gr-quiet">No orders in this period.</p>
            @endforelse
        </div>
        <div class="gr-card">
            <h3>Order conversion @can('visits.view')<a class="cmd-drill" href="{{ route('crm.pipeline') }}">Pipeline</a>@endcan</h3>
            @php $funnelMax = max(1, collect($funnel)->max('count')); @endphp
            @foreach ($funnel as $column)
                <x-cmd-bar :label="$column['label']" :value="$column['count']" :max="$funnelMax" :text="$column['count'].' · '.format_inr($column['value'])" :href="auth()->user()?->can('visits.view') ? route('crm.pipeline') : null" />
            @endforeach
        </div>
    </div>
</section>

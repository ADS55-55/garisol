<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Inventory View</h1>
            @can('reports.view')<p><a href="{{ route('reports.show', ['key' => 'i1']) }}">Open report</a></p>@endcan
            <p>Saleable value is available quantity times unit cost, the same basis as Current Stock.</p>
        </div>
        <a class="gr-btn" href="{{ route('inv.stock') }}">Open stock</a>
    </div>
    <x-cmd-links :reads="['INV stock, batches, alerts']" :acts="['INV alerts']" />

    <div class="inv-kpis" style="grid-template-columns:repeat(4,minmax(0,1fr))">
        <a class="gr-card inv-kpi" href="{{ route('inv.stock') }}"><div class="gr-kpi-label">Stock value</div><div class="gr-kpi-value">{{ format_inr($stock['value']) }}</div></a>
        <a class="gr-card inv-kpi" href="{{ route('inv.stock', ['belowReorder' => 1]) }}"><div class="gr-kpi-label">Below reorder</div><div class="gr-kpi-value">{{ $stock['low'] }}</div></a>
        <a class="gr-card inv-kpi" href="{{ route('inv.alerts') }}"><div class="gr-kpi-label">Near expiry</div><div class="gr-kpi-value">{{ $stock['near'] }}</div></a>
        <a class="gr-card inv-kpi" href="{{ route('inv.quarantine') }}"><div class="gr-kpi-label">Quarantine lots</div><div class="gr-kpi-value">{{ $stock['quarantine'] }}</div></a>
    </div>

    <div class="cmd-grid" style="margin-bottom:14px">
        <div class="gr-card">
            <h3>Inward vs outward this month</h3>
            <div>Inward {{ number_format($flow['inward'], 3) }}</div>
            <div>Outward {{ number_format($flow['outward'], 3) }}</div>
            <div class="gr-quiet">Variance (adjustments) {{ number_format($flow['variance'], 3) }}</div>
            <div>Open samples and trials {{ $flow['samples'] }}</div>
        </div>
        <div class="gr-card">
            <h3>Fast movers</h3>
            @forelse ($flow['fast'] as $row)<div>{{ $row->name }} · {{ $row->qty }}</div>@empty<div class="gr-quiet">No dispatch yet.</div>@endforelse
        </div>
        <div class="gr-card">
            <h3>Slow movers</h3>
            @forelse ($flow['slow'] as $name)<div>{{ $name }}</div>@empty<div class="gr-quiet">None flagged.</div>@endforelse
        </div>
    </div>

    @php
        $maxOf = function ($rows) {
            $max = 0;
            foreach ($rows as $row) {
                $max = max($max, (float) ($row['value'] ?? $row['qty'] ?? 0));
            }
            return max($max, 1);
        };
    @endphp
    <div class="cmd-grid">
        <div class="gr-card">
            <h3>Stock value by category</h3>
            @forelse ($stock['by_category'] as $row)
                <x-cmd-bar :label="$row['name']" :value="$row['value']" :max="$maxOf($stock['by_category'])" :href="route('inv.stock')" />
            @empty
                <p class="gr-quiet">No saleable stock.</p>
            @endforelse
        </div>
        <div class="gr-card">
            <h3>By chemical group</h3>
            @forelse ($stock['by_group'] as $row)
                <x-cmd-bar :label="$row['name']" :value="$row['value']" :max="$maxOf($stock['by_group'])" :href="route('inv.stock')" />
            @empty
                <p class="gr-quiet">No chemical groups on saleable stock.</p>
            @endforelse
        </div>
        <div class="gr-card">
            <h3>Largest on-hand quantities</h3>
            @foreach ($stock['movers'] as $row)
                <x-cmd-bar :label="$row['name']" :value="$row['qty']" :max="$maxOf($stock['movers'])" :text="number_format($row['qty'], 1).' on hand'" :href="route('inv.stock')" />
            @endforeach
        </div>
        <div class="gr-card">
            <h3>Risk</h3>
            <x-cmd-bar label="Below reorder" :value="$stock['low']" :max="max(1, $stock['low'])" :text="$stock['low'].' SKUs'" :href="route('inv.stock', ['belowReorder' => 1])" />
            <x-cmd-bar label="Near expiry" :value="$stock['near']" :max="max(1, $stock['near'])" :text="$stock['near'].' batches'" :href="route('inv.alerts')" />
            <x-cmd-bar label="Expired, still on hand" :value="$stock['expired']" :max="max(1, $stock['expired'])" :text="$stock['expired'].' batches'" :href="route('inv.batches')" />
            <x-cmd-bar label="Sample holds" :value="$stock['samples']" :max="max(1, $stock['samples'])" :text="$stock['samples'].' lots'" :href="route('inv.samples')" />
        </div>
    </div>
</section>

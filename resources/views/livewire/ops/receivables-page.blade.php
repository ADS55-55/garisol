<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Receivables</h1>
            <p class="gr-subheading">What customers owe, how old it is, and who needs chasing.</p>
        </div>
        <div class="inv-actions">
            <button type="button" class="gr-btn" wire:click="export"><i data-lucide="file-output"></i> Export</button>
            <a class="gr-btn primary" href="{{ route('accounts.receipts') }}"><i data-lucide="plus"></i> Record receipt</a>
        </div>
    </div>
    <x-inv-links
        :uses="['OPS Invoices', 'Receipts & PDC', 'Credit / debit notes', 'CTRL Ageing buckets']"
        :feeds="['CMD Collections view', 'CRM Credit check', 'CTRL Customer grading', 'RPT Collections']"
    />

    <div class="inv-kpis" style="grid-template-columns:repeat(5,minmax(0,1fr))">
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Total billed</div><div class="gr-kpi-value">{{ format_inr($summary['billed']) }}</div><div class="gr-quiet">Tax and cash invoices, net of notes</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Collected</div><div class="gr-kpi-value">{{ format_inr($summary['collected']) }}</div><div class="gr-quiet">Cleared receipts</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Outstanding</div><div class="gr-kpi-value">{{ format_inr($summary['outstanding']) }}</div><div class="gr-quiet">{{ $rows->count() }} {{ $groupBy === 'salesperson' ? ($rows->count() === 1 ? 'salesperson' : 'salespeople') : ($rows->count() === 1 ? 'customer' : 'customers') }} in this view</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Collection efficiency</div><div class="gr-kpi-value">{{ $summary['collection_rate'] }}%</div><div class="gr-quiet">Collected ÷ billed</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Overdue 60+</div><div class="gr-kpi-value">{{ format_inr($buckets['b60']) }}</div><div class="gr-quiet">{{ $overdueCustomers->count() }} to escalate</div></div>
    </div>

    <div class="inv-split" style="margin-bottom:16px">
        <div class="gr-card">
            <div class="gr-kpi-label" style="margin-bottom:10px">Ageing · {{ format_inr($bucketOutstanding) }}</div>
            @php $base = max(1, $bucketOutstanding); $colors = ['b0_15' => 'var(--ok)', 'b16_30' => 'var(--warning)', 'b31_60' => 'var(--info)', 'b60' => 'var(--danger)']; $labels = ['b0_15' => '0–15', 'b16_30' => '16–30', 'b31_60' => '31–60', 'b60' => '60+']; @endphp
            <div class="ac-stack">
                @foreach ($buckets as $key => $amount)
                    <i style="width:{{ $amount / $base * 100 }}%;background:{{ $colors[$key] }}"></i>
                @endforeach
            </div>
            <div class="ac-legend">
                @foreach ($labels as $key => $label)
                    <span><i style="background:{{ $colors[$key] }}"></i>{{ $label }} days</span>
                @endforeach
            </div>
            <div class="inv-kpis" style="grid-template-columns:repeat(4,minmax(0,1fr));margin-top:14px">
                @foreach ($labels as $key => $label)
                    <div class="gr-card inv-kpi">
                        <div class="gr-kpi-label">{{ $label }} days</div>
                        <div class="gr-kpi-value" style="color:{{ $colors[$key] }}">{{ format_inr($buckets[$key]) }}</div>
                        <div class="gr-quiet">{{ $base > 0 ? round($buckets[$key] / $base * 100) : 0 }}%</div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="gr-card">
            <div class="gr-kpi-label" style="margin-bottom:8px">Overdue escalation</div>
            @forelse ($overdueCustomers->take(6) as $row)
                <div class="ac-esc">
                    <div><b>{{ $row['label'] }}</b><div class="gr-quiet">{{ format_inr($row['b60']) }} in 60+ @if (($row['bounces'] ?? 0) > 0) · {{ $row['bounces'] }} bounces @endif</div></div>
                    <span class="gr-pill {{ ($row['bounces'] ?? 0) > 0 ? 'danger' : 'warn' }}">{{ ($row['bounces'] ?? 0) > 0 ? 'Bounced' : '60+' }}</span>
                </div>
            @empty
                <p class="gr-muted">Nobody is past 60 days or flagged for a bounce.</p>
            @endforelse
        </div>
    </div>

    <div class="inv-toolbar">
        <div class="inv-seg">
            <button type="button" class="{{ $groupBy === 'customer' ? 'on' : '' }}" wire:click="setGroup('customer')">By customer</button>
            <button type="button" class="{{ $groupBy === 'salesperson' ? 'on' : '' }}" wire:click="setGroup('salesperson')">By salesperson</button>
        </div>
        <input class="gr-input" style="max-width:220px" placeholder="Search…" wire:model.live.debounce.300ms="search">
        @if ($groupBy === 'customer')
            <select class="gr-input" style="max-width:140px" wire:model.live="grade">
                <option value="">All grades</option>
                @foreach ($grades as $name)
                    <option value="{{ $name }}">{{ $name }}</option>
                @endforeach
            </select>
        @endif
    </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>{{ $groupBy === 'customer' ? 'Customer' : 'Salesperson' }}</th>
                    @if ($groupBy === 'customer')<th>Salesperson · grade</th>@endif
                    <th class="num">0–15</th>
                    <th class="num">16–30</th>
                    <th class="num">31–60</th>
                    <th class="num">60+</th>
                    <th class="num">Outstanding</th>
                    @if ($groupBy === 'customer')<th>Oldest overdue invoice</th><th class="num">Bounces</th><th></th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr wire:key="age-{{ $row['key'] }}">
                        <td><b>{{ $row['label'] }}</b></td>
                        @if ($groupBy === 'customer')
                            <td>{{ $row['owner'] ?? '—' }} @if ($row['grade'])<span class="gr-pill">{{ $row['grade'] }}</span>@endif</td>
                        @endif
                        @foreach (['b0_15', 'b16_30', 'b31_60', 'b60'] as $key)
                            <td class="num" @if ($row[$key] > 0 && in_array($key, ['b31_60', 'b60'])) style="color:{{ $colors[$key] }};font-weight:700" @endif>{{ $row[$key] > 0 ? format_inr($row[$key]) : '—' }}</td>
                        @endforeach
                        <td class="num"><b>{{ format_inr($row['total']) }}</b></td>
                        @if ($groupBy === 'customer')
                            <td class="gr-muted">{{ $row['oldest'] }}</td>
                            <td class="num">{{ ($row['bounces'] ?? 0) > 0 ? $row['bounces'] : '0' }}</td>
                            <td style="text-align:right">
                                @if (! empty($row['customer_id']))
                                    <a class="gr-btn" href="{{ route('accounts.ledger', ['customer' => $row['customer_id']]) }}">Ledger</a>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="10" class="gr-muted">No open balances.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

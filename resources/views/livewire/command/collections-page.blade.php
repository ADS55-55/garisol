<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Collections & Receivables</h1>
            @can('reports.view')<p><a href="{{ route('reports.show', ['key' => 'c3']) }}">Open report</a></p>@endcan
            <p>The same outstanding, ageing and receipts as Accounts. Overdue rows open the invoice.</p>
        </div>
        @can('accounts.view')
            <a class="gr-btn" href="{{ route('accounts.receivables') }}">Open receivables</a>
        @endcan
    </div>
    <x-cmd-links :reads="['ACCTS ledger, receipts, PDC']" :acts="['ACCTS receivables']" />

    <div class="inv-kpis" style="grid-template-columns:repeat(4,minmax(0,1fr))">
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Billed</div><div class="gr-kpi-value">{{ format_inr($summary['billed']) }}</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Collected</div><div class="gr-kpi-value">{{ format_inr($summary['collected']) }}</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Collection efficiency</div><div class="gr-kpi-value">{{ $summary['collection_rate'] }}%</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Overdue 60+ (shown)</div><div class="gr-kpi-value">{{ format_inr($overdue60) }}</div></div>
    </div>

    @php
        $maxOf = fn ($rows) => max(1, collect($rows)->max('total'));
    @endphp
    <div class="cmd-grid">
        <div class="gr-card">
            <h3>Ageing by customer</h3>
            @foreach ($byCustomer as $row)
                <x-cmd-bar :label="$row['label']" :value="$row['total']" :max="$maxOf($byCustomer)" :href="gated_route('accounts.view', 'accounts.ledger', ['customer' => $row['customer_id']])" />
            @endforeach
        </div>
        <div class="gr-card">
            <h3>Ageing by salesperson</h3>
            @foreach ($byPerson as $row)
                <x-cmd-bar :label="$row['label']" :value="$row['total']" :max="$maxOf($byPerson)" :href="gated_route('accounts.view', 'accounts.receivables')" />
            @endforeach
        </div>
        <div class="gr-card">
            <h3>PDC maturity · {{ now()->format('F') }} @can('accounts.view')<a class="cmd-drill" href="{{ route('accounts.cheques') }}">Cheque register</a>@endcan</h3>
            @forelse ($pdcs as $pdc)
                <div class="cmd-row" style="padding:8px 0">
                    <div style="flex:1">
                        <b>{{ $pdc->customer?->name ?? 'Receipt' }}</b>
                        <small>{{ $pdc->cheque_date?->format('d M') }} · {{ $pdc->reference_no ?: $pdc->receipt_number }}</small>
                    </div>
                    <span>{{ format_inr($pdc->amount) }}</span>
                </div>
            @empty
                <p class="gr-quiet">No PDC matures this month.</p>
            @endforelse
        </div>
    </div>

    <div class="cmd-section">Overdue escalation</div>
    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Salesperson</th>
                    <th>Oldest invoice</th>
                    <th class="num">Days</th>
                    <th class="num">Balance</th>
                    <th>Bounces</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($overdue as $row)
                    <tr>
                        <td>@if (auth()->user()?->can('customers.view'))<a href="{{ route('crm.customers.show', $row['customer_id']) }}"><b>{{ $row['customer'] }}</b></a>@else<b>{{ $row['customer'] }}</b>@endif</td>
                        <td>{{ $row['owner'] }}</td>
                        <td>@if (auth()->user()?->can('invoices.view'))<a href="{{ route('ops.invoices.show', $row['invoice_id']) }}">{{ $row['number'] }}</a>@else{{ $row['number'] }}@endif</td>
                        <td class="num">{{ $row['days'] }}</td>
                        <td class="num">{{ format_inr($row['balance']) }}</td>
                        <td>{{ $row['bounces'] ?: '0' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="gr-muted">No overdue invoices.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

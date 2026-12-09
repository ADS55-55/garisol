<section class="buyer-page">
    <div class="buyer-hero">
        <div>
            <h1 class="buyer-title">Ledger</h1>
            <p class="buyer-sub">{{ $label }}</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <a class="gr-btn sm" href="{{ route('buyer.ledger.pdf', ['format' => 'pdf', 'period' => $period, 'from' => $from, 'to' => $to]) }}">PDF</a>
            <a class="gr-btn sm" href="{{ route('buyer.ledger.pdf', ['format' => 'excel', 'period' => $period, 'from' => $from, 'to' => $to]) }}">Excel</a>
        </div>
    </div>
    <div class="buyer-nav" style="margin-bottom:12px">
        @foreach (['this_month' => 'This month', 'last_month' => 'Last month', 'this_fy' => 'This FY', 'custom' => 'Custom'] as $key => $label)
            <button type="button" class="buyer-nav-link {{ $period === $key ? 'is-active' : '' }}" wire:click="$set('period', '{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>
    @if ($period === 'custom')
        <div style="display:flex;gap:8px;margin-bottom:12px">
            <input type="date" class="gr-input" wire:model.live="from">
            <input type="date" class="gr-input" wire:model.live="to">
        </div>
    @endif
    <div class="buyer-kpi-grid">
        <div class="buyer-kpi"><span>Opening</span><strong>{{ format_inr($opening) }}</strong></div>
        <div class="buyer-kpi"><span>Closing</span><strong>{{ format_inr($closing) }}</strong></div>
    </div>
    <div class="buyer-panel">
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead><tr><th>Date</th><th>Type</th><th>Reference</th><th>Debit</th><th>Credit</th><th>Balance</th></tr></thead>
                <tbody>
                    <tr>
                        <td data-label="Date">{{ \Illuminate\Support\Carbon::parse($from)->format('d M Y') }}</td>
                        <td data-label="Type">Opening</td>
                        <td data-label="Reference"></td><td></td><td></td>
                        <td data-label="Balance" class="gr-mono">{{ format_inr($opening) }}</td>
                    </tr>
                    @foreach ($rows as $row)
                        <tr>
                            <td data-label="Date">{{ $row['date'] ? \Illuminate\Support\Carbon::parse($row['date'])->format('d M Y') : '' }}</td>
                            <td data-label="Type">{{ $row['type'] }}</td>
                            <td data-label="Reference" class="gr-mono">{{ $row['ref'] }}</td>
                            <td data-label="Debit" class="gr-mono">{{ ($row['debit'] ?? 0) > 0 ? format_inr($row['debit']) : '—' }}</td>
                            <td data-label="Credit" class="gr-mono">{{ ($row['credit'] ?? 0) > 0 ? format_inr($row['credit']) : '—' }}</td>
                            <td data-label="Balance" class="gr-mono">{{ format_inr($row['balance']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>

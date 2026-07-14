<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <h1 class="gr-heading">Receivables</h1>
            <p class="gr-subheading">Billed vs collected with ageing. Click a customer row to open the ledger.</p>
        </div>
    </div>

    <div class="gr-grid-3" style="margin-bottom:14px">
        <div class="gr-card">
            <div class="gr-kpi-label">Billed</div>
            <div class="gr-kpi-value" style="font-size:26px">{{ format_inr($summary['billed']) }}</div>
        </div>
        <div class="gr-card">
            <div class="gr-kpi-label">Collected</div>
            <div class="gr-kpi-value" style="font-size:26px">{{ format_inr($summary['collected']) }}</div>
        </div>
        <div class="gr-card">
            <div class="gr-kpi-label">Outstanding</div>
            <div class="gr-kpi-value" style="font-size:26px;color:var(--warning)">{{ format_inr($summary['outstanding']) }}</div>
        </div>
    </div>

    <div class="gr-card" style="margin-bottom:16px">
        <div class="gr-between" style="margin-bottom:8px">
            <span class="gr-kpi-label">Collection rate</span>
            <span class="gr-mono">{{ $summary['collection_rate'] }}%</span>
        </div>
        <div class="gr-progress" style="height:10px">
            <span style="width:{{ min(100, $summary['collection_rate']) }}%"></span>
        </div>
    </div>

    <div class="gr-row" style="margin-bottom:12px">
        <button type="button" class="gr-btn {{ $groupBy === 'customer' ? 'primary' : '' }}" wire:click="setGroup('customer')">By customer</button>
        <button type="button" class="gr-btn {{ $groupBy === 'salesperson' ? 'primary' : '' }}" wire:click="setGroup('salesperson')">By salesperson</button>
    </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>{{ $groupBy === 'customer' ? 'Customer' : 'Salesperson' }}</th>
                    <th>0–15</th>
                    <th>16–30</th>
                    <th>31–60</th>
                    <th>60+</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr @if($groupBy === 'customer' && !empty($row['customer_id'])) style="cursor:pointer" wire:click="openLedger({{ $row['customer_id'] }})" @endif>
                        <td>
                            <div style="font-weight:600">{{ $row['label'] }}</div>
                            @if (!empty($row['customer_code']))
                                <div class="gr-mono gr-quiet" style="font-size:11px">{{ $row['customer_code'] }}</div>
                            @endif
                        </td>
                        @foreach (['b0_15','b16_30','b31_60','b60'] as $bucket)
                            @php
                                $val = $row[$bucket];
                                $heat = $maxBucket > 0 ? min(1, $val / $maxBucket) : 0;
                                $bg = $val > 0 ? 'rgba(220,90,90,'.(0.08 + $heat * 0.35).')' : 'transparent';
                            @endphp
                            <td class="gr-mono gr-age-cell" style="background:{{ $bg }}">{{ $val > 0 ? format_inr($val) : '—' }}</td>
                        @endforeach
                        <td class="gr-mono" style="font-weight:700">{{ format_inr($row['total']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="gr-muted">No open receivables.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

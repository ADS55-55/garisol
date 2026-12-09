<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Customer Ledger</h1>
            <p class="gr-subheading">Running statement of invoices, receipts and notes, for any period.</p>
        </div>
        @if ($customer)
            <div class="inv-actions">
                <button type="button" class="gr-btn" wire:click="email">Email statement</button>
                <button type="button" class="gr-btn" wire:click="export">Export</button>
                <button type="button" class="gr-btn primary" onclick="window.print()">Statement PDF</button>
            </div>
        @endif
    </div>
    <x-inv-links
        :uses="['OPS Invoices', 'Receipts & PDC', 'Credit / debit notes']"
        :feeds="['CRM Customer page', 'CMD Customer intelligence', 'Tally']"
    />
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif

    <div class="inv-toolbar">
        <select class="gr-input" style="max-width:280px" wire:model.live="customer">
            <option value="">Choose a customer</option>
            @foreach ($customers as $option)
                <option value="{{ $option->id }}">{{ $option->name }} · {{ $option->customer_code }}</option>
            @endforeach
        </select>
        <input class="gr-input" style="max-width:150px" type="date" wire:model.live="from">
        <span class="gr-quiet">to</span>
        <input class="gr-input" style="max-width:150px" type="date" wire:model.live="to">
        <div class="inv-seg">
            <button type="button" class="{{ $preset === 'month' ? 'on' : '' }}" wire:click="applyPreset('month')">This month</button>
            <button type="button" class="{{ $preset === 'quarter' ? 'on' : '' }}" wire:click="applyPreset('quarter')">Quarter</button>
            <button type="button" class="{{ $preset === 'custom' ? 'on' : '' }}" wire:click="$set('preset', 'custom')">Custom</button>
        </div>
    </div>

    @if ($customer)
        @php
            $ageTotal = max(1, (float) (($ageing['b0_15'] ?? 0) + ($ageing['b16_30'] ?? 0) + ($ageing['b31_60'] ?? 0) + ($ageing['b60'] ?? 0)));
            $tones = ['INVOICE' => '', 'RECEIPT' => 'ok', 'CREDIT_NOTE' => 'info', 'DEBIT_NOTE' => 'warn'];
        @endphp
        <div class="inv-kpis" style="grid-template-columns:repeat(5,minmax(0,1fr))">
            <div class="gr-card inv-kpi"><div class="gr-kpi-label">Opening · {{ \Illuminate\Support\Carbon::parse($from)->format('d M') }}</div><div class="gr-kpi-value">{{ format_inr($opening) }}</div></div>
            <div class="gr-card inv-kpi"><div class="gr-kpi-label">Debits</div><div class="gr-kpi-value">{{ format_inr($debits) }}</div><div class="gr-quiet">Invoices and debit notes</div></div>
            <div class="gr-card inv-kpi"><div class="gr-kpi-label">Credits</div><div class="gr-kpi-value">{{ format_inr($credits) }}</div><div class="gr-quiet">Receipts and credit notes</div></div>
            <div class="gr-card inv-kpi"><div class="gr-kpi-label">Closing · {{ \Illuminate\Support\Carbon::parse($to)->format('d M') }}</div><div class="gr-kpi-value">{{ format_inr($closing) }}</div></div>
            <div class="gr-card inv-kpi">
                <div class="gr-kpi-label">Ageing of open balance</div>
                <div class="ac-stack" style="margin-top:12px">
                    <i style="width:{{ ($ageing['b0_15'] ?? 0) / $ageTotal * 100 }}%;background:var(--ok)"></i>
                    <i style="width:{{ ($ageing['b16_30'] ?? 0) / $ageTotal * 100 }}%;background:var(--warning)"></i>
                    <i style="width:{{ ($ageing['b31_60'] ?? 0) / $ageTotal * 100 }}%;background:var(--info)"></i>
                    <i style="width:{{ ($ageing['b60'] ?? 0) / $ageTotal * 100 }}%;background:var(--danger)"></i>
                </div>
            </div>
        </div>

        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead><tr><th>Date</th><th>Type</th><th>Reference</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Balance</th></tr></thead>
                <tbody>
                    <tr><td>{{ \Illuminate\Support\Carbon::parse($from)->format('d M') }}</td><td colspan="4"><b>Opening balance</b></td><td class="num"><b>{{ format_inr($opening) }}</b></td></tr>
                    @foreach ($entries as $entry)
                        <tr wire:key="led-{{ $loop->index }}">
                            <td>{{ $entry['date'] ? \Illuminate\Support\Carbon::parse($entry['date'])->format('d M') : '—' }}</td>
                            <td><span class="gr-pill {{ $tones[$entry['type']] ?? '' }}">{{ str_replace('_', ' ', $entry['type']) }}</span></td>
                            <td class="gr-mono">{{ $entry['ref'] }}</td>
                            <td class="num">{{ $entry['debit'] ? format_inr($entry['debit']) : '' }}</td>
                            <td class="num">{{ $entry['credit'] ? format_inr($entry['credit']) : '' }}</td>
                            <td class="num"><b>{{ format_inr($entry['balance']) }}</b></td>
                        </tr>
                    @endforeach
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($to)->format('d M') }}</td>
                        <td colspan="2"><b>Closing balance</b></td>
                        <td class="num">{{ format_inr($debits) }}</td>
                        <td class="num">{{ format_inr($credits) }}</td>
                        <td class="num"><b>{{ format_inr($closing) }}</b></td>
                    </tr>
                </tbody>
            </table>
        </div>
    @else
        <div class="gr-card"><p class="gr-muted">Pick a customer to see the statement.</p></div>
    @endif
</section>

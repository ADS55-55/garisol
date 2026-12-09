<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Tally Export</h1>
            <p class="gr-subheading">Export vouchers as Tally-compatible XML. Garrisol imports them into its own Tally.</p>
        </div>
    </div>
    <x-inv-links
        :uses="['CTRL Integrations → Tally ledgers', 'Invoices', 'Receipts', 'Credit / debit notes']"
        :feeds="['Tally (import)', 'Audit log']"
    />
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif

    <div class="inv-split">
        <div class="gr-card">
            <div class="gr-kpi-label" style="margin-bottom:10px">New export</div>
            <div class="inv-form">
                <div><label class="gr-label">From</label><input class="gr-input" type="date" wire:model.live="from"></div>
                <div><label class="gr-label">To</label><input class="gr-input" type="date" wire:model.live="to"></div>
            </div>
            <div class="gr-kpi-label" style="margin:16px 0 8px">Vouchers</div>
            @foreach ($groups as $key => $group)
                <label class="ac-check">
                    <input type="checkbox" wire:model.live="include.{{ $key }}">
                    <span style="flex:1">{{ $group['label'] }}</span>
                    <span class="gr-quiet">{{ $group['count'] }} · {{ format_inr($group['value']) }}</span>
                </label>
            @endforeach
            <div class="gr-kpi-label" style="margin:16px 0 8px">Ledger mapping</div>
            <p class="gr-muted">Sales ledger: <b>{{ $mapping['sales_ledger'] ?? 'Sales GST' }}</b> · Tax ledgers: <b>{{ $mapping['tax_ledgers'] ?? 'CGST Output, SGST Output, IGST Output' }}</b> · Party ledger: customer name</p>
            @if ($missingGstin->isNotEmpty())
                <div class="gr-flash" style="margin-top:12px">{{ $missingGstin->count() }} {{ \Illuminate\Support\Str::plural('customer', $missingGstin->count()) }} without a GSTIN in this period: {{ $missingGstin->take(4)->join(', ') }}. They export as unregistered.</div>
            @endif
            @if ($canExport)
                <button type="button" class="gr-btn primary" style="width:100%;justify-content:center;margin-top:14px" wire:click="generate">
                    {{ $duplicateReady ? 'Generate again' : 'Generate XML' }}
                </button>
            @endif
        </div>
        <div class="gr-card">
            <div class="gr-kpi-label" style="margin-bottom:10px">Export history</div>
            <div class="gr-table-wrap">
                <table class="gr-table">
                    <thead><tr><th>When</th><th>Period</th><th class="num">Vouchers</th><th>By</th></tr></thead>
                    <tbody>
                        @forelse ($history as $row)
                            <tr>
                                <td>{{ $row->created_at?->timezone('Asia/Kolkata')->format('d M H:i') }}</td>
                                <td>{{ $row->period_from?->format('d M') }} – {{ $row->period_to?->format('d M Y') }}</td>
                                <td class="num">{{ $row->voucher_count }}</td>
                                <td>{{ $row->creator?->name }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="gr-muted">No exports yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="gr-quiet" style="margin-top:12px">A second export of the same dates warns you first, so the same voucher is not imported twice by accident. Every export is written to the audit log.</p>
        </div>
    </div>
</section>

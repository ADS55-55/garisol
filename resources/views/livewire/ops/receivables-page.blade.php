<section class="gr-content cust-page">
    @if (session('flash'))
        <div class="gr-flash">{{ session('flash') }}</div>
    @endif

    <div class="leads-kpi-grid">
        <div class="leads-kpi tone-open" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Outstanding</span>
                <span class="leads-kpi-icon"><i data-lucide="wallet"></i></span>
            </div>
            <div class="leads-kpi-value acct-kpi-money">{{ format_inr_short($summary['outstanding']) }}</div>
            <div class="leads-kpi-foot">{{ $openCount }} {{ $openCount === 1 ? 'customer' : 'customers' }} still open</div>
        </div>
        <div class="leads-kpi tone-converted" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Collected</span>
                <span class="leads-kpi-icon"><i data-lucide="banknote"></i></span>
            </div>
            <div class="leads-kpi-value acct-kpi-money">{{ format_inr_short($summary['collected']) }}</div>
            <div class="leads-kpi-foot">Cleared receipts</div>
        </div>
        <div class="leads-kpi tone-all" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Billed</span>
                <span class="leads-kpi-icon"><i data-lucide="file-text"></i></span>
            </div>
            <div class="leads-kpi-value acct-kpi-money">{{ format_inr_short($summary['billed']) }}</div>
            <div class="leads-kpi-foot">Invoices, net of notes</div>
        </div>
        <div class="leads-kpi tone-hold" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Collection</span>
                <span class="leads-kpi-icon"><i data-lucide="trending-up"></i></span>
            </div>
            <div class="leads-kpi-value">{{ $summary['collection_rate'] }}%</div>
            <div class="leads-kpi-foot">Collected against billed</div>
        </div>
        <div class="leads-kpi tone-dropped" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Overdue 60+</span>
                <span class="leads-kpi-icon"><i data-lucide="triangle-alert"></i></span>
            </div>
            <div class="leads-kpi-value acct-kpi-money">{{ format_inr_short($overdue60) }}</div>
            <div class="leads-kpi-foot">{{ $chaseCount }} to chase</div>
        </div>
    </div>

    <div class="rcv-home-actions">
        <a class="rcv-balances" href="{{ route('accounts.receivables.book') }}">
            <span class="rcv-balances-icon"><i data-lucide="users"></i></span>
            <span>Open balances</span>
        </a>
    </div>
    <div class="rcv-collect-stage">
        <div class="rcv-home-collect">
            @can('accounts.create')
                <a class="acct-choice is-collect" href="{{ route('accounts.receivables.collect') }}">
                    <span class="acct-choice-glow"></span>
                    <span class="acct-choice-icon"><i data-lucide="plus"></i></span>
                    <span class="acct-choice-label">Record collection</span>
                </a>
            @endcan
        </div>
    </div>

    <div class="rcv-log">
        <div class="rcv-log-top">
            <div>
                <strong>Collections</strong>
                <p>The last 5, newest first.</p>
            </div>
        </div>
        @if ($viewing)
            <div class="gr-card" style="display:grid;gap:12px;margin-bottom:12px">
                <div class="gr-between">
                    <strong>{{ $viewing->receipt_number }}</strong>
                    <button type="button" class="gr-btn sm" wire:click="closeReceipt">Close</button>
                </div>
                <div class="c360-chip-row">
                    <div class="c360-chip"><span>Date</span><strong>{{ $viewing->receipt_date?->format('d M Y') }}</strong></div>
                    <div class="c360-chip"><span>Customer</span><strong>{{ $viewing->customer?->name ?? '—' }}</strong></div>
                    <div class="c360-chip"><span>How</span><strong>{{ $viewing->mode?->value ?? '—' }}</strong></div>
                    <div class="c360-chip"><span>Kind</span><strong>{{ $viewing->allocations_count > 1 ? 'Grouped' : 'Individual' }}</strong></div>
                    <div class="c360-chip"><span>Amount</span><strong>{{ format_inr($viewing->amount) }}</strong></div>
                    <div class="c360-chip"><span>Reference</span><strong>{{ $viewing->reference_no ?: '—' }}</strong></div>
                </div>
                <div class="gr-table-wrap">
                    <table class="gr-table">
                        <thead><tr><th>Invoice</th><th class="num">Amount</th></tr></thead>
                        <tbody>
                            @forelse ($viewing->allocations as $line)
                                <tr>
                                    <td>{{ $line->invoice?->invoice_number ?? 'On account' }}</td>
                                    <td class="num">{{ format_inr($line->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="gr-muted">No invoices on this receipt.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Receipt</th>
                        <th>Customer</th>
                        <th>How</th>
                        <th>Kind</th>
                        <th>Against</th>
                        <th class="num">Amount</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($log as $receipt)
                        <tr wire:key="log-{{ $receipt->id }}">
                            <td>{{ $receipt->receipt_date?->format('d M Y') }}</td>
                            <td class="gr-mono">{{ $receipt->receipt_number }}</td>
                            <td>{{ $receipt->customer?->name ?? '—' }}</td>
                            <td>{{ $receipt->mode?->value ?? '—' }}</td>
                            <td>{{ $receipt->allocations_count > 1 ? 'Grouped' : 'Individual' }}</td>
                            <td class="gr-muted">{{ $receipt->allocations->map(fn ($line) => $line->invoice?->invoice_number)->filter()->join(', ') ?: '—' }}</td>
                            <td class="num"><b>{{ format_inr($receipt->amount) }}</b></td>
                            <td><button type="button" class="gr-btn sm" wire:click="viewReceipt({{ $receipt->id }})">View</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="gr-muted">No collections recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="rcv-log-foot">
            <a class="gr-btn" href="{{ route('accounts.receivables.history') }}">History</a>
        </div>
    </div>
</section>

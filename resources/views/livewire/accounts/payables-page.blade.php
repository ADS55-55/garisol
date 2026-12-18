<section class="gr-content cust-page">
    @if (session('flash'))
        <div class="gr-flash">{{ session('flash') }}</div>
    @endif

    <div class="leads-kpi-grid">
        <div class="leads-kpi tone-open" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Owed on GRNs</span>
                <span class="leads-kpi-icon"><i data-lucide="landmark"></i></span>
            </div>
            <div class="leads-kpi-value acct-kpi-money">{{ format_inr_short($summary['owed']) }}</div>
            <div class="leads-kpi-foot">{{ $summary['suppliers'] }} {{ $summary['suppliers'] === 1 ? 'supplier' : 'suppliers' }} still open</div>
        </div>
        <div class="leads-kpi tone-converted" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Paid to suppliers</span>
                <span class="leads-kpi-icon"><i data-lucide="banknote"></i></span>
            </div>
            <div class="leads-kpi-value acct-kpi-money">{{ format_inr_short($summary['paid_suppliers']) }}</div>
            <div class="leads-kpi-foot">Payments against GRNs</div>
        </div>
        <div class="leads-kpi tone-hold" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Sundry spent</span>
                <span class="leads-kpi-icon"><i data-lucide="receipt"></i></span>
            </div>
            <div class="leads-kpi-value acct-kpi-money">{{ format_inr_short($summary['sundry']) }}</div>
            <div class="leads-kpi-foot">Electricity, salary, rent, and the rest</div>
        </div>
        <div class="leads-kpi tone-all" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Open GRNs</span>
                <span class="leads-kpi-icon"><i data-lucide="truck"></i></span>
            </div>
            <div class="leads-kpi-value">{{ $summary['open_grns'] }}</div>
            <div class="leads-kpi-foot">Posted and not fully paid</div>
        </div>
        <div class="leads-kpi tone-dropped" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Suppliers owed</span>
                <span class="leads-kpi-icon"><i data-lucide="users"></i></span>
            </div>
            <div class="leads-kpi-value">{{ $summary['suppliers'] }}</div>
            <div class="leads-kpi-foot">Who we still have to pay</div>
        </div>
    </div>

    <div class="rcv-home-actions">
        <a class="rcv-balances" href="{{ route('accounts.payables.book') }}">
            <span class="rcv-balances-icon"><i data-lucide="users"></i></span>
            <span>Open balances</span>
        </a>
    </div>

    <div class="rcv-collect-stage">
        <div class="pay-actions">
            @can('accounts.create')
                <a class="acct-choice is-grn" href="{{ route('accounts.payables.grn') }}">
                    <span class="acct-choice-glow"></span>
                    <span class="acct-choice-icon"><i data-lucide="truck"></i></span>
                    <span class="acct-choice-label">Against GRN</span>
                </a>
                <a class="acct-choice is-sundry" href="{{ route('accounts.payables.sundry') }}">
                    <span class="acct-choice-glow"></span>
                    <span class="acct-choice-icon"><i data-lucide="receipt"></i></span>
                    <span class="acct-choice-label">Sundry expense</span>
                </a>
            @endcan
        </div>
    </div>

    <div class="rcv-log">
        <div class="rcv-log-top">
            <div>
                <strong>Payments</strong>
                <p>The last 5, newest first.</p>
            </div>
        </div>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Paid to</th>
                        <th>How</th>
                        <th>Against</th>
                        <th class="num">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recent as $payment)
                        <tr wire:key="pay-{{ $payment->id }}">
                            <td>{{ $payment->payment_date?->format('d M Y') }}</td>
                            <td>{{ $payment->kind === 'sundry' ? ($payment->expenseHead?->name ?? 'Sundry') : ($payment->supplier?->name ?? '—') }}</td>
                            <td>{{ $payment->mode ?: '—' }}</td>
                            <td class="gr-muted">{{ $payment->kind === 'sundry' ? 'Sundry' : ($payment->lines->count().' GRN'.($payment->lines->count() === 1 ? '' : 's')) }}</td>
                            <td class="num"><b>{{ format_inr($payment->amount) }}</b></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="gr-muted">No payments recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="rcv-log-foot">
            <a class="gr-btn" href="{{ route('accounts.payables.history') }}">History</a>
        </div>
    </div>
</section>

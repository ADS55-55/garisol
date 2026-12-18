<section class="gr-content cust-page">
    @if (session('flash'))
        <div class="gr-flash">{{ session('flash') }}</div>
    @endif

    <div class="leads-kpi-grid">
        <div class="leads-kpi tone-converted" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Approved</span>
                <span class="leads-kpi-icon"><i data-lucide="circle-check"></i></span>
            </div>
            <div class="leads-kpi-value acct-kpi-money">{{ format_inr_short($summary['approved']) }}</div>
            <div class="leads-kpi-foot">{{ $isDebit ? 'Added back to what they owe' : 'Taken off what they owe' }}</div>
        </div>
        <div class="leads-kpi tone-hold" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Waiting</span>
                <span class="leads-kpi-icon"><i data-lucide="calendar-clock"></i></span>
            </div>
            <div class="leads-kpi-value acct-kpi-money">{{ format_inr_short($summary['waiting_amount']) }}</div>
            <div class="leads-kpi-foot">{{ $summary['waiting'] }} {{ $summary['waiting'] === 1 ? 'note' : 'notes' }} with approval</div>
        </div>
        <div class="leads-kpi tone-all" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Notes</span>
                <span class="leads-kpi-icon"><i data-lucide="{{ $isDebit ? 'file-plus-2' : 'file-minus-2' }}"></i></span>
            </div>
            <div class="leads-kpi-value">{{ $summary['count'] }}</div>
            <div class="leads-kpi-foot">Raised so far</div>
        </div>
        <div class="leads-kpi tone-open" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Customers</span>
                <span class="leads-kpi-icon"><i data-lucide="users"></i></span>
            </div>
            <div class="leads-kpi-value">{{ $summary['customers'] }}</div>
            <div class="leads-kpi-foot">With a {{ $isDebit ? 'debit' : 'credit' }} note</div>
        </div>
        <div class="leads-kpi tone-dropped" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">This month</span>
                <span class="leads-kpi-icon"><i data-lucide="calendar-days"></i></span>
            </div>
            <div class="leads-kpi-value">{{ $summary['month'] }}</div>
            <div class="leads-kpi-foot">Raised since {{ now()->format('1 M') }}</div>
        </div>
    </div>

    <div class="rcv-collect-stage">
        <div class="rcv-home-collect">
            @can('accounts.create')
                <a class="acct-choice {{ $isDebit ? 'is-grn' : 'is-collect' }}" href="{{ route('accounts.notes.raise', ['type' => $type]) }}">
                    <span class="acct-choice-glow"></span>
                    <span class="acct-choice-icon"><i data-lucide="plus"></i></span>
                    <span class="acct-choice-label">Raise {{ $isDebit ? 'debit' : 'credit' }} note</span>
                </a>
            @endcan
        </div>
    </div>

    <div class="rcv-log">
        <div class="rcv-log-top">
            <div>
                <strong>Latest notes</strong>
                <p>The last 5, newest first.</p>
            </div>
        </div>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Against</th>
                        <th>Status</th>
                        <th class="num">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recent as $note)
                        <tr wire:key="note-{{ $note->id }}">
                            <td>{{ $note->created_at?->timezone('Asia/Kolkata')->format('d M Y') }}</td>
                            <td>{{ $note->customer?->name ?? '—' }}</td>
                            <td>{{ $note->invoice?->invoice_number ?? '—' }}</td>
                            <td>{{ str_replace('_', ' ', (string) $note->status) }}</td>
                            <td class="num"><b>{{ format_inr($note->totalAmount()) }}</b></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="gr-muted">No {{ $isDebit ? 'debit' : 'credit' }} notes yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="rcv-log-foot">
            <a class="gr-btn" href="{{ route('accounts.notes.history', ['type' => $type]) }}">History</a>
        </div>
    </div>
</section>

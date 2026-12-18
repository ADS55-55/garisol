<section class="gr-content cust-page">
    <div class="rcv-log">
        <div class="rcv-log-top">
            <div>
                <a class="led-back" href="{{ route('accounts.payables') }}">Payables</a>
                <strong>All payments</strong>
                <p>Every payment, newest first.</p>
            </div>
            <div class="leads-search-wrap">
                <i data-lucide="search"></i>
                <input type="search" class="leads-search" placeholder="Supplier, expense, reference…" wire:model.live.debounce.300ms="search">
            </div>
        </div>
        <x-data-table-pagination :paginator="$rows" />
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Paid to</th>
                        <th>How</th>
                        <th>Against</th>
                        <th>Reference</th>
                        <th class="num">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $payment)
                        <tr wire:key="ph-{{ $payment->id }}">
                            <td>{{ $payment->payment_date?->format('d M Y') }}</td>
                            <td>{{ $payment->kind === 'sundry' ? ($payment->expenseHead?->name ?? 'Sundry') : ($payment->supplier?->name ?? '—') }}</td>
                            <td>{{ $payment->mode ?: '—' }}</td>
                            <td class="gr-muted">{{ $payment->kind === 'sundry' ? 'Sundry' : ($payment->lines->count().' GRN'.($payment->lines->count() === 1 ? '' : 's')) }}</td>
                            <td>{{ $payment->reference ?: '—' }}</td>
                            <td class="num"><b>{{ format_inr($payment->amount) }}</b></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="gr-muted">No payments recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

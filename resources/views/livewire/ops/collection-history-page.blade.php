<section class="gr-content cust-page">
    <div class="rcv-log">
        <div class="rcv-log-top">
            <div>
                <a class="led-back" href="{{ route('accounts.receivables') }}">Receivables</a>
                <strong>All collections</strong>
                <p>Every receipt, newest first.</p>
            </div>
            <div class="leads-search-wrap">
                <i data-lucide="search"></i>
                <input type="search" class="leads-search" placeholder="Customer, receipt, reference…" wire:model.live.debounce.300ms="search">
            </div>
        </div>
        <x-data-table-pagination :paginator="$rows" />
        @if ($viewing)
            <div class="gr-card" style="display:grid;gap:12px">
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
                            @foreach ($viewing->allocations as $line)
                                <tr>
                                    <td>{{ $line->invoice?->invoice_number ?? 'On account' }}</td>
                                    <td class="num">{{ format_inr($line->amount) }}</td>
                                </tr>
                            @endforeach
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
                    @forelse ($rows as $receipt)
                        <tr wire:key="hist-{{ $receipt->id }}">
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
    </div>
</section>

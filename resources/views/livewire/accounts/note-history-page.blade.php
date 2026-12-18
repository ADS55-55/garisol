<section class="gr-content cust-page">
    <div class="rcv-log">
        <div class="rcv-log-top">
            <div>
                <a class="led-back" href="{{ route('accounts.notes', ['type' => $type]) }}">{{ $isDebit ? 'Debit notes' : 'Credit notes' }}</a>
                <strong>All {{ $isDebit ? 'debit' : 'credit' }} notes</strong>
                <p>Every note, newest first.</p>
            </div>
            <div class="leads-search-wrap">
                <i data-lucide="search"></i>
                <input type="search" class="leads-search" placeholder="Customer, invoice, reason…" wire:model.live.debounce.300ms="search">
            </div>
        </div>
        <x-data-table-pagination :paginator="$rows" />
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Note</th>
                        <th>Customer</th>
                        <th>Against</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th class="num">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $note)
                        <tr wire:key="nh-{{ $note->id }}">
                            <td>{{ $note->created_at?->timezone('Asia/Kolkata')->format('d M Y') }}</td>
                            <td class="gr-mono">{{ str_starts_with((string) $note->note_number, 'TMP-') ? 'Pending number' : $note->note_number }}</td>
                            <td>{{ $note->customer?->name ?? '—' }}</td>
                            <td>{{ $note->invoice?->invoice_number ?? '—' }}</td>
                            <td class="gr-muted">{{ \Illuminate\Support\Str::limit($note->reason, 80) }}</td>
                            <td>{{ str_replace('_', ' ', (string) $note->status) }}</td>
                            <td class="num"><b>{{ format_inr($note->totalAmount()) }}</b></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="gr-muted">No {{ $isDebit ? 'debit' : 'credit' }} notes yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

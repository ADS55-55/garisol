<section class="buyer-page">
    <div class="buyer-hero">
        <div>
            <h1 class="buyer-title">Invoices</h1>
            <p class="buyer-sub">The PDF is the same tax invoice the office prints.</p>
        </div>
    </div>
    <div class="buyer-nav" style="margin-bottom:12px">
        @foreach (['all' => 'All', 'unpaid' => 'Unpaid', 'overdue' => 'Overdue', 'paid' => 'Paid'] as $key => $label)
            <button type="button" class="buyer-nav-link {{ $tab === $key ? 'is-active' : '' }}" wire:click="$set('tab', '{{ $key }}')">{{ $label }} {{ $counts[$key] }}</button>
        @endforeach
    </div>
    <div class="buyer-panel">
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead><tr><th>Invoice</th><th>Date</th><th>Status</th><th>Paid</th><th>Balance</th><th></th></tr></thead>
                <tbody>
                    @forelse ($rows as $invoice)
                        @php
                            $label = $invoice->status === \App\Enums\InvoiceStatus::PAID ? 'Paid' : ($invoice->status === \App\Enums\InvoiceStatus::PARTIAL ? 'Part-paid' : (($invoice->is_overdue || $invoice->status === \App\Enums\InvoiceStatus::OVERDUE) ? 'Overdue' : 'Unpaid'));
                        @endphp
                        <tr>
                            <td data-label="Invoice" class="gr-mono">{{ $invoice->invoice_number }}</td>
                            <td data-label="Date">{{ $invoice->invoice_date?->format('d M Y') }}</td>
                            <td data-label="Status"><span class="gr-pill {{ $label === 'Overdue' ? 'danger' : ($label === 'Paid' ? '' : 'warn') }}">{{ $label }}</span></td>
                            <td data-label="Paid" class="gr-mono">{{ format_inr($invoice->paidAmount()) }}</td>
                            <td data-label="Balance" class="gr-mono">{{ format_inr($invoice->balance) }}</td>
                            <td data-label="PDF"><a class="gr-btn sm" href="{{ route('buyer.invoices.pdf', $invoice) }}">PDF</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="gr-muted" style="text-align:center;padding:24px">No invoices in this tab.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

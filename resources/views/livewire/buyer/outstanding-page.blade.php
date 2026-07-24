<section class="buyer-page">
    <div class="buyer-hero">
        <div>
            <h1 class="buyer-title">Outstanding</h1>
            <p class="buyer-sub">Open invoices and recent ledger movement.</p>
        </div>
    </div>

    <div class="buyer-kpi-grid">
        <div class="buyer-kpi">
            <span>Outstanding</span>
            <strong class="{{ ($snapshot['outstanding'] ?? 0) > 0 ? 'is-due' : '' }}">{{ format_inr($snapshot['outstanding'] ?? 0) }}</strong>
        </div>
        <div class="buyer-kpi">
            <span>Invoice outstanding</span>
            <strong>{{ format_inr($snapshot['invoice_outstanding'] ?? 0) }}</strong>
        </div>
        <div class="buyer-kpi">
            <span>Open order total</span>
            <strong>{{ format_inr($snapshot['open_order_total'] ?? 0) }}</strong>
        </div>
        <div class="buyer-kpi">
            <span>Available credit</span>
            <strong class="is-ok">{{ format_inr($snapshot['available_credit'] ?? 0) }}</strong>
        </div>
    </div>

    <div class="buyer-panel" style="margin-bottom:14px">
        <div class="buyer-panel-head"><h2>Open invoices</h2></div>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Date</th>
                        <th>Due</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($openInvoices as $invoice)
                        <tr>
                            <td class="gr-mono">{{ $invoice->invoice_number }}</td>
                            <td>{{ $invoice->invoice_date?->format('d M Y') }}</td>
                            <td class="gr-mono {{ $invoice->is_overdue ? 'gr-negative' : '' }}">{{ $invoice->due_date?->format('d M Y') }}</td>
                            <td class="gr-mono">{{ format_inr($invoice->grand_total) }}</td>
                            <td><span class="gr-pill {{ $invoice->display_status === \App\Enums\InvoiceStatus::OVERDUE ? 'danger' : 'warn' }}">{{ $invoice->display_status->value }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="gr-muted" style="text-align:center;padding:24px">No open invoices.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="buyer-panel">
        <div class="buyer-panel-head"><h2>Ledger (latest)</h2></div>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Reference</th>
                        <th>Debit</th>
                        <th>Credit</th>
                        <th>Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ledger as $row)
                        <tr>
                            <td class="gr-mono">{{ $row['date'] ? \Illuminate\Support\Carbon::parse($row['date'])->format('d M Y') : '—' }}</td>
                            <td><span class="gr-pill">{{ $row['type'] }}</span></td>
                            <td class="gr-mono" style="font-size:12px">{{ $row['ref'] }}</td>
                            <td class="gr-mono">{{ $row['debit'] > 0 ? format_inr($row['debit']) : '—' }}</td>
                            <td class="gr-mono">{{ $row['credit'] > 0 ? format_inr($row['credit']) : '—' }}</td>
                            <td class="gr-mono" style="font-weight:600">{{ format_inr($row['balance']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="gr-muted" style="text-align:center;padding:24px">No ledger activity yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <div class="gr-row" style="gap:8px;margin-bottom:6px">
                <span class="gr-mono gr-quiet">{{ $invoice->invoice_number }}</span>
                <span class="gr-pill {{ $displayStatus === \App\Enums\InvoiceStatus::OVERDUE ? 'danger' : ($displayStatus === \App\Enums\InvoiceStatus::PAID ? '' : 'warn') }}">{{ $displayStatus->value }}</span>
                @if ($invoice->type === \App\Enums\InvoiceType::CASH)
                    <span class="gr-pill info">CASH</span>
                @endif
            </div>
            <h1 class="gr-heading">{{ $invoice->customer?->name }}</h1>
            <p class="gr-subheading">
                {{ $invoice->invoice_date?->format('d M Y') }}
                · Due {{ $invoice->due_date?->format('d M Y') }}
                · SO {{ $invoice->salesOrder?->so_number }}
                · Challan {{ $invoice->dispatch?->dispatch_number }}
            </p>
        </div>
        <div class="gr-row" style="gap:8px;flex-wrap:wrap">
            <a href="{{ route('ops.invoices') }}" class="gr-btn">All invoices</a>
            <a href="{{ route('ops.invoices.print', $invoice) }}" class="gr-btn" target="_blank">Print</a>
            <a href="{{ route('ops.invoices.pdf', $invoice) }}" class="gr-btn primary">Download PDF</a>
            @if ($invoice->customer?->email)
                <button type="button" class="gr-btn" wire:click="emailCustomer">Email to customer</button>
            @endif
        </div>
    </div>
    @if ($emailNote ?? false)
        <p class="gr-quiet" style="margin:0 0 12px">{{ $emailNote }}</p>
    @endif

    <div class="gr-grid-3" style="margin-bottom:16px">
        <div class="gr-card">
            <div class="gr-kpi-label">Grand total</div>
            <div class="gr-kpi-value" style="font-size:24px">{{ format_inr($invoice->grand_total) }}</div>
        </div>
        <div class="gr-card">
            <div class="gr-kpi-label">Paid</div>
            <div class="gr-kpi-value" style="font-size:24px">{{ format_inr($paid) }}</div>
            <div class="gr-progress" style="margin-top:10px;height:8px"><span style="width:{{ $progress }}%"></span></div>
        </div>
        <div class="gr-card">
            <div class="gr-kpi-label">Balance</div>
            <div class="gr-kpi-value" style="font-size:24px;{{ $balance > 0 ? 'color:var(--danger)' : '' }}">{{ format_inr($balance) }}</div>
        </div>
    </div>

    <div class="gr-table-wrap" style="margin-bottom:16px">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>HSN</th>
                    <th>Qty</th>
                    <th>Rate</th>
                    <th>Taxable</th>
                    <th>CGST</th>
                    <th>SGST</th>
                    <th>IGST</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->lines as $line)
                    <tr>
                        <td>
                            <div style="font-weight:600">{{ $line->product?->name }}</div>
                            <div class="gr-mono gr-quiet" style="font-size:11px">{{ $line->product?->item_code }}</div>
                        </td>
                        <td class="gr-mono">{{ $line->hsn_code }}</td>
                        <td class="gr-mono">{{ rtrim(rtrim(number_format((float)$line->qty, 3, '.', ''), '0'), '.') }} {{ $line->uom }}</td>
                        <td class="gr-mono">{{ format_inr($line->rate) }}</td>
                        <td class="gr-mono">{{ format_inr($line->taxable) }}</td>
                        <td class="gr-mono">{{ format_inr($line->cgst) }}</td>
                        <td class="gr-mono">{{ format_inr($line->sgst) }}</td>
                        <td class="gr-mono">{{ format_inr($line->igst) }}</td>
                        <td class="gr-mono">{{ format_inr($line->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="gr-grid-2-1">
        <div class="gr-card">
            <div class="gr-kpi-label" style="margin-bottom:10px">Tax summary</div>
            <div class="gr-between" style="margin-bottom:6px"><span class="gr-quiet">Taxable</span><span class="gr-mono">{{ format_inr($invoice->total_taxable) }}</span></div>
            <div class="gr-between" style="margin-bottom:6px"><span class="gr-quiet">CGST</span><span class="gr-mono">{{ format_inr($invoice->cgst) }}</span></div>
            <div class="gr-between" style="margin-bottom:6px"><span class="gr-quiet">SGST</span><span class="gr-mono">{{ format_inr($invoice->sgst) }}</span></div>
            <div class="gr-between" style="margin-bottom:6px"><span class="gr-quiet">IGST</span><span class="gr-mono">{{ format_inr($invoice->igst) }}</span></div>
            <div class="gr-between" style="padding-top:8px;border-top:1px solid var(--border)">
                <span style="font-weight:700">Grand</span>
                <span class="gr-mono" style="font-weight:700">{{ format_inr($invoice->grand_total) }}</span>
            </div>
            <p class="gr-muted" style="font-size:12px;margin-top:12px">{{ $invoice->amount_in_words }}</p>
        </div>
        <div style="display:grid;gap:12px">
            <div class="gr-card">
                <div class="gr-kpi-label" style="margin-bottom:10px">Allocations</div>
                @forelse ($invoice->allocations as $alloc)
                    <div class="gr-between" style="font-size:13px;margin-bottom:6px">
                        <span class="gr-mono">{{ $alloc->receipt?->receipt_number }}</span>
                        <span>{{ format_inr($alloc->amount) }} · {{ $alloc->receipt?->mode?->value }}</span>
                    </div>
                @empty
                    <p class="gr-muted" style="font-size:12px">No receipts allocated yet.</p>
                @endforelse
            </div>
            @if ($canCancelHint)
                <div class="gr-card" style="border-color:rgba(217,146,43,.35)">
                    <div class="gr-kpi-label">Cancellation</div>
                    <p class="gr-muted" style="font-size:12px;margin-top:8px">
                        Invoices are never edited or deleted. A full-value credit note, approved in Accounts, is how an invoice is cancelled.
                        @can('accounts.view')
                            <a href="{{ route('accounts.notes', ['type' => 'credit']) }}">Open credit notes</a>
                        @endcan
                    </p>
                </div>
            @endif
        </div>
    </div>
</section>

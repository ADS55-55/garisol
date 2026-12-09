<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <h1 class="gr-heading">Invoices</h1>
            <p class="gr-subheading">B2B tax invoices and cash sales. Never edited — cancel only via credit note.</p>
        </div>
    </div>

    @if ($uninvoiced->isNotEmpty())
        <div class="gr-card" style="margin-bottom:16px">
            <div class="gr-kpi-label" style="margin-bottom:10px">Ready to invoice</div>
            <div style="display:grid;gap:8px">
                @foreach ($uninvoiced as $d)
                    <div class="gr-between" style="font-size:13px">
                        <div>
                            <span class="gr-mono">{{ $d->dispatch_number }}</span>
                            <span class="gr-quiet"> · {{ $d->salesOrder?->so_number }} · {{ $d->salesOrder?->customer?->name }}</span>
                        </div>
                        @can('invoices.create')
                            <a href="{{ route('ops.invoices.create', array_filter(['dispatch' => $d, 'cash_sale' => request()->boolean('cash_sale') ? 1 : null])) }}" class="gr-btn primary" style="height:28px">Create invoice</a>
                        @endcan
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="gr-between" style="margin-bottom:12px;flex-wrap:wrap;gap:10px">
        <input type="search" class="gr-input" style="max-width:280px" placeholder="Search invoice or customer…" wire:model.live.debounce.300ms="search">
        <div class="gr-row">
            <select class="gr-input sm" style="width:160px" wire:model.live="statusFilter">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}">{{ $status->value }}</option>
                @endforeach
            </select>
            <select class="gr-input sm" style="width:90px" wire:model.live="perPage">
                <option value="10">10</option>
                <option value="15">15</option>
                <option value="25">25</option>
                <option value="50">50</option>
            </select>
        </div>
    </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('invoice_number')">Number</th>
                    <th class="gr-sortable" wire:click="sortBy('invoice_date')">Date</th>
                    <th>Customer</th>
                    <th>Taxable</th>
                    <th>GST</th>
                    <th class="gr-sortable" wire:click="sortBy('grand_total')">Total</th>
                    <th class="gr-sortable" wire:click="sortBy('due_date')">Due</th>
                    <th>Progress</th>
                    <th class="gr-sortable" wire:click="sortBy('status')">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $invoice)
                    @php
                        $gst = (float) $invoice->cgst + (float) $invoice->sgst + (float) $invoice->igst;
                        $status = $invoice->display_status;
                        $pct = $invoice->paymentProgressPct();
                    @endphp
                    <tr wire:key="inv-{{ $invoice->id }}">
                        <td class="gr-mono">
                            <a href="{{ route('ops.invoices.show', $invoice) }}" style="color:var(--green-light)">{{ $invoice->invoice_number }}</a>
                            @if ($invoice->type === \App\Enums\InvoiceType::CASH)
                                <span class="gr-pill info" style="margin-left:4px">CASH</span>
                            @endif
                        </td>
                        <td>{{ $invoice->invoice_date?->format('d M Y') }}</td>
                        <td>
                            <div style="font-weight:600">{{ $invoice->customer?->name }}</div>
                            <div class="gr-mono gr-quiet" style="font-size:11px">{{ $invoice->customer?->customer_code }}</div>
                        </td>
                        <td class="gr-mono">{{ format_inr($invoice->total_taxable) }}</td>
                        <td class="gr-mono">{{ format_inr($gst) }}</td>
                        <td class="gr-mono">{{ format_inr($invoice->grand_total) }}</td>
                        <td class="gr-mono {{ $invoice->is_overdue ? 'gr-negative' : '' }}">{{ $invoice->due_date?->format('d M Y') }}</td>
                        <td style="min-width:110px">
                            <div class="gr-progress" style="height:6px;margin-bottom:4px">
                                <span style="width:{{ $pct }}%;background:{{ $pct >= 100 ? 'var(--green)' : ($pct > 0 ? 'var(--info)' : 'var(--border-strong)') }}"></span>
                            </div>
                            <span class="gr-quiet" style="font-size:10px">{{ $pct }}%</span>
                        </td>
                        <td>
                            <span class="gr-pill {{ $status === \App\Enums\InvoiceStatus::OVERDUE ? 'danger' : ($status === \App\Enums\InvoiceStatus::PAID ? '' : ($status === \App\Enums\InvoiceStatus::PARTIAL ? 'warn' : ($status === \App\Enums\InvoiceStatus::CANCELLED ? 'danger' : 'warn'))) }}">
                                {{ $status->value }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="gr-muted">No invoices yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$items" />
</section>

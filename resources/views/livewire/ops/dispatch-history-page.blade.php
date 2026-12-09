<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Dispatch History</h1>
            <p>Search posted and cancelled dispatches by customer, invoice, batch, vehicle or date.</p>
        </div>
    </div>
    <div class="gr-grid-3" style="margin-bottom:12px">
        <input class="gr-input" placeholder="Customer" wire:model.live.debounce.300ms="customer">
        <input class="gr-input" placeholder="Invoice" wire:model.live.debounce.300ms="invoice">
        <input class="gr-input" placeholder="Batch" wire:model.live.debounce.300ms="batch">
        <input class="gr-input" placeholder="Vehicle" wire:model.live.debounce.300ms="vehicle">
        <input class="gr-input" type="date" wire:model.live="from">
        <input class="gr-input" type="date" wire:model.live="to">
    </div>
    <div class="gr-card">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Challan</th><th>Date</th><th>Customer</th><th>Invoice</th><th>Vehicle</th><th>Delivery</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row->dispatch_number }} <a href="{{ route('ops.dispatch.gate-pass', $row) }}" target="_blank">Gate pass</a></td>
                        <td>{{ $row->dispatch_date?->format('d M Y') }}</td>
                        <td>{{ $row->salesOrder?->customer?->name }}</td>
                        <td>
                            @php $linked = $row->lines->pluck('invoice')->filter()->unique('id'); @endphp
                            @forelse ($linked as $invoice)
                                @can('invoices.view')
                                    <a href="{{ route('ops.invoices.show', $invoice) }}">{{ $invoice->invoice_number }}</a>@if (! $loop->last), @endif
                                @else
                                    {{ $invoice->invoice_number }}@if (! $loop->last), @endif
                                @endcan
                            @empty
                                —
                            @endforelse
                        </td>
                        <td>{{ $row->vehicle_no ?: '—' }}</td>
                        <td>{{ $row->delivery_status?->value ? str_replace('_', ' ', $row->delivery_status->value) : $row->status->value }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="gr-muted">No dispatches match.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div style="margin-top:12px">{{ $rows->links() }}</div>
    </div>
</section>

<section class="gr-content so-page">
    <div class="leads-kpi-grid so-kpi-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))">
        @foreach ($kpis as $option)
            <button type="button" class="leads-kpi {{ $filter === $option['key'] ? 'is-active' : '' }} tone-{{ $option['tone'] }}" style="font:inherit" wire:click="setFilter('{{ $option['key'] }}')">
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">{{ $option['label'] }}</span>
                    <span class="leads-kpi-icon"><i data-lucide="{{ $option['icon'] }}"></i></span>
                </div>
                <div class="leads-kpi-value">{{ number_format($counts[$option['key']] ?? 0) }}</div>
                <div class="leads-kpi-foot">{{ $filter === $option['key'] ? 'Showing now' : $option['foot'] }}</div>
            </button>
        @endforeach
    </div>

    <div class="iv-list-bar">
        <div class="leads-search-wrap">
            <i data-lucide="search"></i>
            <input type="search" class="leads-search" placeholder="Search invoice or customer…" wire:model.live.debounce.300ms="search">
        </div>
        <div class="leads-filter-row">
            @foreach ($kpis as $option)
                <button type="button" class="leads-filter-btn {{ $filter === $option['key'] ? 'is-active' : '' }}" wire:click="setFilter('{{ $option['key'] }}')">{{ $option['label'] }}</button>
            @endforeach
        </div>
        <select class="gr-input" wire:model.live="statusFilter">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}">{{ ucwords(strtolower(str_replace('_', ' ', $status->value))) }}</option>
            @endforeach
        </select>
    </div>

    <div class="gr-table-wrap so-table-wrap">
        <table class="gr-table so-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('invoice_number')">Number</th>
                    <th class="gr-sortable" wire:click="sortBy('invoice_date')">Date</th>
                    <th>Customer</th>
                    <th class="gr-sortable num" wire:click="sortBy('grand_total')">Total</th>
                    <th class="gr-sortable" wire:click="sortBy('due_date')">Due</th>
                    <th class="gr-sortable" wire:click="sortBy('status')">Payment</th>
                    <th>Dispatch</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invoices as $invoice)
                    @php
                        $status = $invoice->display_status;
                        $tone = match ($status) {
                            \App\Enums\InvoiceStatus::OVERDUE, \App\Enums\InvoiceStatus::CANCELLED => 'blacklist',
                            \App\Enums\InvoiceStatus::PAID => 'active',
                            \App\Enums\InvoiceStatus::PARTIAL => 'hold',
                            default => 'all',
                        };
                        $isDispatched = $invoice->dispatch_id
                            || $invoice->salesOrder?->dispatches->contains(fn ($d) => $d->status === \App\Enums\DispatchStatus::POSTED);
                    @endphp
                    <tr wire:key="inv-{{ $invoice->id }}">
                        <td class="gr-mono">
                            <a href="{{ route('ops.invoices.show', $invoice) }}" class="so-code">{{ $invoice->invoice_number }}</a>
                        </td>
                        <td>{{ $invoice->invoice_date?->format('d M Y') }}</td>
                        <td>
                            <div class="so-customer">{{ $invoice->customer?->name }}</div>
                            <div class="gr-mono gr-quiet" style="font-size:11px">{{ $invoice->customer?->customer_code }}</div>
                        </td>
                        <td class="num">{{ format_inr($invoice->grand_total) }}</td>
                        <td class="{{ $invoice->is_overdue ? 'gr-negative' : '' }}">{{ $invoice->due_date?->format('d M Y') }}</td>
                        <td><span class="cust-status tone-{{ $tone }}">{{ ucwords(strtolower(str_replace('_', ' ', $status->value))) }}</span></td>
                        <td>
                            @if ($isDispatched)
                                <span class="cust-status tone-active">Dispatched</span>
                            @else
                                <span class="cust-status tone-hold">Yet to dispatch</span>
                            @endif
                        </td>
                        <td style="white-space:nowrap;text-align:right">
                            <a href="{{ route('ops.invoices.show', $invoice) }}" class="gr-btn sm">View</a>
                            <a href="{{ route('ops.invoices.pdf', $invoice) }}" class="gr-btn sm">Download</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="cust-empty">No invoices in this view.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-data-table-pagination :paginator="$invoices" />
</section>

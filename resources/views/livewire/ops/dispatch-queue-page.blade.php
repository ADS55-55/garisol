<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <h1 class="gr-heading">Dispatch Queue</h1>
            <p class="gr-subheading">Orders with invoiced quantity that has not been dispatched yet.</p>
        </div>
    </div>

    <x-data-table-toolbar :search="$search" :per-page="$perPage" />

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('so_number')">SO #</th>
                    <th>Customer</th>
                    <th class="gr-sortable" wire:click="sortBy('order_date')">Date</th>
                    <th>Status</th>
                    <th>Remaining</th>
                    <th>Stock cover</th>
                    <th>Backorder</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    @php $f = $fulfillment[$order->id] ?? ['remaining' => 0, 'available' => 0, 'backorder' => 0, 'lines' => collect()]; @endphp
                    <tr wire:key="dq-{{ $order->id }}">
                        <td class="gr-mono">
                            <a href="{{ route('ops.orders.show', $order) }}" style="color:var(--green-light)">{{ $order->so_number }}</a>
                        </td>
                        <td>
                            <div style="font-weight:600">{{ $order->customer?->name }}</div>
                            <div class="gr-mono gr-quiet" style="font-size:11px">{{ $order->customer?->customer_code }}</div>
                        </td>
                        <td>{{ $order->order_date?->format('d M Y') }}</td>
                        <td>
                            <span class="gr-pill {{ $order->status === \App\Enums\SalesOrderStatus::PARTIALLY_DISPATCHED ? 'warn' : '' }}">
                                {{ $order->status?->value }}
                            </span>
                        </td>
                        <td class="gr-mono">{{ rtrim(rtrim(number_format($f['remaining'], 3, '.', ''), '0'), '.') }}</td>
                        <td class="gr-mono">{{ rtrim(rtrim(number_format($f['available'], 3, '.', ''), '0'), '.') }}</td>
                        <td>
                            @if ($f['backorder'] > 0.0001)
                                <span class="gr-pill danger">{{ rtrim(rtrim(number_format($f['backorder'], 3, '.', ''), '0'), '.') }} short</span>
                            @else
                                <span class="gr-quiet">—</span>
                            @endif
                        </td>
                        <td>
                            @if ($canCreate && $f['available'] > 0.0001)
                                <a href="{{ route('ops.dispatch.create', $order) }}" class="gr-btn primary" style="height:28px">Dispatch</a>
                            @elseif ($canCreate)
                                <span class="gr-pill warn">Awaiting stock</span>
                            @endif
                        </td>
                    </tr>
                    @if ($f['lines']->isNotEmpty())
                        <tr class="gr-dispatch-detail" wire:key="dqd-{{ $order->id }}">
                            <td colspan="8" style="padding-top:0;padding-bottom:14px">
                                <div style="font-size:11px;color:var(--muted);display:flex;flex-wrap:wrap;gap:10px 18px">
                                    @foreach ($f['lines'] as $row)
                                        <span>
                                            <strong>{{ $row['so_line']->product?->item_code }}</strong>
                                            rem {{ rtrim(rtrim(number_format($row['remaining'], 3, '.', ''), '0'), '.') }}
                                            · stock {{ rtrim(rtrim(number_format($row['available'], 3, '.', ''), '0'), '.') }}
                                            @if ($row['invoice'] && auth()->user()?->can('invoices.view'))
                                                · <a href="{{ route('ops.invoices.show', $row['invoice']) }}">{{ $row['invoice']->invoice_number }}</a>
                                            @elseif ($row['invoice'])
                                                · {{ $row['invoice']->invoice_number }}
                                            @endif
                                            @if ($row['backorder'] > 0)
                                                · <span class="gr-negative">BO {{ rtrim(rtrim(number_format($row['backorder'], 3, '.', ''), '0'), '.') }}</span>
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="8" class="gr-muted">No orders waiting for dispatch.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$orders" />
</section>

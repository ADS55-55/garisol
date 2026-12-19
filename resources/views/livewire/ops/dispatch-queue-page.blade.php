<section class="gr-content so-page">
    @if (session('status'))
        <div class="gr-flash">{{ session('status') }}</div>
    @endif

    <div class="leads-kpi-grid so-kpi-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))">
        @foreach ($kpis as $option)
            <div class="leads-kpi tone-{{ $option['tone'] }}">
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">{{ $option['label'] }}</span>
                    <span class="leads-kpi-icon"><i data-lucide="{{ $option['icon'] }}"></i></span>
                </div>
                <div class="leads-kpi-value">{{ number_format($counts[$option['key']] ?? 0) }}</div>
                <div class="leads-kpi-foot">{{ $option['foot'] }}</div>
            </div>
        @endforeach
    </div>

    <div class="iq-filter-slot">
        <div></div>
        <div class="leads-filter-row">
            <button type="button" class="leads-filter-btn {{ $filter === 'waiting' ? 'is-active' : '' }}" wire:click="setFilter('waiting')">Waiting to be dispatched</button>
            <button type="button" class="leads-filter-btn {{ $filter === 'dispatched' ? 'is-active' : '' }}" wire:click="setFilter('dispatched')">Dispatched</button>
        </div>
    </div>

    <div class="iv-list-bar">
        <div class="leads-search-wrap">
            <i data-lucide="search"></i>
            <input type="search" class="leads-search" placeholder="Search order or customer…" wire:model.live.debounce.300ms="q">
        </div>
        <span></span>
        <span></span>
    </div>

    <div class="gr-table-wrap so-table-wrap">
        <table class="gr-table so-table">
            <thead>
                @if ($filter === 'dispatched')
                    <tr>
                        <th>What</th>
                        <th>Number</th>
                        <th>Customer</th>
                        <th>Sent on</th>
                        <th class="num">Qty</th>
                        <th>Paper</th>
                    </tr>
                @else
                    <tr>
                        <th style="width:72px">Queue</th>
                        <th>What</th>
                        <th>Number</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th class="num">To send</th>
                        <th class="num">In stock</th>
                        <th>Next</th>
                    </tr>
                @endif
            </thead>
            <tbody>
                @if ($filter === 'dispatched')
                    @forelse ($orders as $row)
                        @if ($row['kind'] === 'sample-sent')
                            @php $sample = $row['sample']; @endphp
                            <tr wire:key="sent-s-{{ $sample->id }}">
                                <td>Sample</td>
                                <td class="gr-mono">{{ $sample->sample_no }}</td>
                                <td>
                                    <div class="so-customer">{{ $sample->customer_name }}</div>
                                    <div class="gr-quiet" style="font-size:11px">{{ $sample->product_name }}</div>
                                </td>
                                <td>{{ $sample->dispatched_at?->timezone('Asia/Kolkata')->format('d M Y') }}</td>
                                <td class="num">{{ rtrim(rtrim(number_format((float) $sample->qty, 3, '.', ''), '0'), '.') }} {{ $sample->unit }}</td>
                                <td>
                                    @if ($sample->delivery_note_no)
                                        <a href="{{ route('ops.sample-note', $sample) }}" class="gr-btn sm">Delivery note</a>
                                    @endif
                                </td>
                            </tr>
                        @else
                            @php
                                $shipment = $row['dispatch'];
                                $order = $shipment->salesOrder;
                                $qty = $shipment->lines->sum('qty');
                            @endphp
                            <tr wire:key="sent-d-{{ $shipment->id }}">
                                <td>Sale</td>
                                <td>
                                    <div class="so-code">{{ $shipment->dispatch_number }}</div>
                                    <div class="gr-quiet" style="font-size:11px">{{ $order?->so_number }}</div>
                                </td>
                                <td>
                                    <div class="so-customer">{{ $order?->customer?->name }}</div>
                                    <div class="gr-mono gr-quiet" style="font-size:11px">{{ $order?->customer?->customer_code }}</div>
                                </td>
                                <td>{{ $shipment->dispatch_date?->format('d M Y') }}</td>
                                <td class="num">{{ rtrim(rtrim(number_format((float) $qty, 3, '.', ''), '0'), '.') }}</td>
                                <td>
                                    <a href="{{ route('ops.dispatch.challan', $shipment) }}" class="gr-btn sm">Delivery note</a>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="6" class="dq-empty">
                                <div class="dq-empty-card">
                                    <div class="gr-empty-icon"><i data-lucide="truck"></i></div>
                                    <div class="gr-empty-title">Nothing has left yet</div>
                                    <p class="gr-empty-body">Orders and samples you send from the waiting list show up here.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                @else
                @forelse ($orders as $row)
                    @if ($row['kind'] === 'sample')
                        @php $sample = $row['sample']; @endphp
                        <tr wire:key="dq-s-{{ $sample->id }}">
                            <td class="gr-muted">—</td>
                            <td>Sample</td>
                            <td class="gr-mono">{{ $sample->sample_no }}</td>
                            <td>
                                <div class="so-customer">{{ $sample->customer_name }}</div>
                                <div class="gr-quiet" style="font-size:11px">{{ $sample->product_name }}</div>
                            </td>
                            <td>{{ $sample->created_at?->format('d M Y') }}</td>
                            <td class="num">{{ rtrim(rtrim(number_format((float) $sample->qty, 3, '.', ''), '0'), '.') }} {{ $sample->unit }}</td>
                            <td class="num">—</td>
                            <td>
                                @if ($sample->status === 'issued')
                                    @can('create', App\Models\Dispatch::class)
                                        <button type="button" class="gr-btn sm primary" wire:click="sendSample({{ $sample->id }})">Send sample</button>
                                    @else
                                        <span class="cust-status tone-active">Can send</span>
                                    @endcan
                                @else
                                    <span class="cust-status tone-hold">Waiting approval</span>
                                @endif
                            </td>
                        </tr>
                    @else
                        @php
                            $order = $row['order'];
                            $f = $row['fulfillment'];
                        @endphp
                        <tr wire:key="dq-{{ $order->id }}">
                            <td>
                                <input class="gr-input" type="number" min="1" value="{{ $order->dispatch_rank }}"
                                       wire:change="setRank({{ $order->id }}, $event.target.value)"
                                       style="width:64px;text-align:center" aria-label="Queue position for {{ $order->so_number }}">
                            </td>
                            <td>Sale</td>
                            <td>
                                <a href="{{ route('ops.orders.show', $order) }}" class="so-code" wire:navigate>{{ $order->so_number }}</a>
                            </td>
                            <td>
                                <div class="so-customer">{{ $order->customer?->name }}</div>
                                <div class="gr-mono gr-quiet" style="font-size:11px">{{ $order->customer?->customer_code }}</div>
                            </td>
                            <td>{{ $order->order_date?->format('d M Y') }}</td>
                            <td class="num">{{ rtrim(rtrim(number_format($f['remaining'], 3, '.', ''), '0'), '.') }}</td>
                            <td class="num">{{ rtrim(rtrim(number_format($f['available'], 3, '.', ''), '0'), '.') }}</td>
                            <td>
                                @if ($row['short'])
                                    <span class="cust-status tone-hold">Need stock</span>
                                @else
                                    @can('create', App\Models\Dispatch::class)
                                        <a href="{{ route('ops.dispatch.create', $order) }}" class="gr-btn sm primary" wire:navigate>Send order</a>
                                    @else
                                        <span class="cust-status tone-active">Can send</span>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="8" class="dq-empty">
                            <div class="dq-empty-card">
                                <div class="gr-empty-icon"><i data-lucide="truck"></i></div>
                                <div class="gr-empty-title">Nothing waiting to leave</div>
                                <p class="gr-empty-body">Approved sales and samples that have not left the factory show up here.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
                @endif
            </tbody>
        </table>
    </div>
    <div class="gr-pagination">{{ $orders->links() }}</div>
</section>

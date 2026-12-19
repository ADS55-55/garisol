@php
    $fmt = fn ($qty) => rtrim(rtrim(number_format((float) $qty, 3, '.', ''), '0'), '.');
@endphp

<section class="gr-content smp-page">
    <div class="smp-sheet">
        @if ($flash)
            <div class="gr-flash">{{ $flash }}</div>
        @endif

        <div class="smp-toolbar">
            <a href="{{ route('inv.purchase-orders') }}" class="gr-btn sm" wire:navigate>Back to purchase orders</a>
            @if ($order->status === 'approved')
                <a href="{{ route('inv.inward', ['view' => 'form', 'po' => $order->id]) }}" class="gr-btn sm primary" wire:navigate>Inward against this PO</a>
            @endif
        </div>

        <section class="apd-card smp-card">
            <div class="smp-hero">
                <span class="c360-code">{{ $order->po_number }}</span>
                @if ($order->status === 'pending_approval')
                    <span class="cust-status tone-hold">Pending</span>
                @elseif ($order->status === 'approved')
                    <span class="cust-status tone-active">Approved</span>
                @elseif ($order->status === 'rejected')
                    <span class="cust-status tone-blacklist">Rejected</span>
                @endif
            </div>

            <div class="apd-grid smp-facts">
                <div class="apd-field">
                    <span class="apd-label">Supplier</span>
                    <span class="apd-value">{{ $order->supplier?->name }}</span>
                </div>
                <div class="apd-field">
                    <span class="apd-label">Date</span>
                    <span class="apd-value">{{ $order->po_date?->format('d M Y') }}</span>
                </div>
                <div class="apd-field">
                    <span class="apd-label">Expected</span>
                    <span class="apd-value">{{ $order->expected_on?->format('d M Y') ?: '—' }}</span>
                </div>
                <div class="apd-field">
                    <span class="apd-label">Amount</span>
                    <span class="apd-value">{{ format_inr($amount) }}</span>
                </div>
            </div>

            <div class="gr-table-wrap smp-table">
                <table class="gr-table cust-table">
                    <thead>
                        <tr>
                            <th>Material</th>
                            <th>Packing</th>
                            <th class="num">Ordered</th>
                            <th class="num">Received</th>
                            <th class="num">Still open</th>
                            <th class="num">Rate</th>
                            <th class="num">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->lines as $line)
                            <tr>
                                <td>
                                    <span class="cust-name">{{ $line->product?->name }}</span>
                                    <div class="gr-quiet" style="margin-top:2px">{{ $line->product?->item_code }}</div>
                                </td>
                                <td>
                                    @if ($line->pack_label)
                                        {{ $line->pack_label }}
                                        @if ($line->pack_count)
                                            · {{ $fmt($line->pack_count) }} × {{ $fmt($line->pack_each) }}
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="num">{{ $fmt($line->qty) }}</td>
                                <td class="num">{{ $fmt($line->qty_received) }}</td>
                                <td class="num">{{ $fmt($line->remaining()) }}</td>
                                <td class="num">{{ format_inr($line->rate) }}</td>
                                <td class="num">{{ format_inr((float) $line->qty * (float) $line->rate) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($order->remarks)
                <div class="smp-notes">
                    <div class="apd-field">
                        <span class="apd-label">Remarks</span>
                        <span class="apd-value smp-copy">{{ $order->remarks }}</span>
                    </div>
                </div>
            @endif

        </section>
    </div>
</section>

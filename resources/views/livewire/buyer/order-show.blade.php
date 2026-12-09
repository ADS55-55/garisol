<section class="buyer-page">
    <a href="{{ route('buyer.orders') }}" class="gr-btn" wire:navigate>Back to orders</a>
    <div class="buyer-hero">
        <div>
            <h1 class="buyer-title">{{ $order->so_number }}</h1>
            <p class="buyer-sub">{{ $order->order_date?->format('d M Y') }} · {{ $order->status?->value }}</p>
        </div>
    </div>
    <div class="buyer-panel" style="margin-bottom:14px">
        <div class="buyer-panel-head"><h2>Status</h2></div>
        <div style="padding:14px">
            @foreach ($steps as $step)
                <div style="display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-bottom:1px solid var(--border)">
                    <strong>{{ $step['label'] }}</strong>
                    <span class="gr-muted">{{ $step['done'] ? ($step['when'] ?: 'Done') : '—' }}</span>
                </div>
            @endforeach
        </div>
    </div>
    <div class="buyer-panel">
        <div class="buyer-panel-head"><h2>Items</h2></div>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead><tr><th>Product</th><th>Qty</th><th>Rate</th><th>Amount</th></tr></thead>
                <tbody>
                    @foreach ($order->lines as $line)
                        <tr>
                            <td data-label="Product">{{ $line->product?->name }}</td>
                            <td data-label="Qty" class="gr-mono">{{ $line->qty }}</td>
                            <td data-label="Rate" class="gr-mono">{{ format_inr($line->rate) }}</td>
                            <td data-label="Amount" class="gr-mono">{{ format_inr($line->line_total ?? $line->amount ?? 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="buyer-order-totals" style="padding:12px 14px">
            <span>Taxable<strong>{{ format_inr($order->total_taxable) }}</strong></span>
            <span>GST<strong>{{ format_inr($order->total_gst) }}</strong></span>
            <span>Total<strong>{{ format_inr($order->grand_total) }}</strong></span>
        </div>
    </div>
</section>

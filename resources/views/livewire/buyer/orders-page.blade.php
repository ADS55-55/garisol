<section class="buyer-page">
    @if (session('buyer_flash'))
        <div class="gr-flash">{{ session('buyer_flash') }}</div>
    @endif

    <div class="buyer-hero">
        <div>
            <h1 class="buyer-title">Orders</h1>
            <p class="buyer-sub">Every sales order placed on your account.</p>
        </div>
        <a href="{{ route('buyer.orders.create') }}" class="gr-btn primary" wire:navigate>Place new order</a>
    </div>

    <div class="buyer-panel">
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Taxable</th>
                        <th>GST</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td class="gr-mono" style="color:var(--green-light)"><a href="{{ route('buyer.orders.show', $order) }}" wire:navigate>{{ $order->so_number }}</a></td>
                            <td>{{ $order->order_date?->format('d M Y') }}</td>
                            <td><span class="gr-pill {{ $order->status === \App\Enums\SalesOrderStatus::PENDING_APPROVAL ? 'warn' : ($order->status === \App\Enums\SalesOrderStatus::CANCELLED ? 'danger' : '') }}">{{ $order->status?->value }}</span></td>
                            <td class="gr-mono">{{ format_inr($order->total_taxable) }}</td>
                            <td class="gr-mono">{{ format_inr($order->total_gst) }}</td>
                            <td class="gr-mono">{{ format_inr($order->grand_total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="gr-muted" style="text-align:center;padding:28px">No orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-data-table-pagination :paginator="$orders" />
    </div>
</section>

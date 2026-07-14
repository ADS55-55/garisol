<section class="portal-pad">
    <div class="gr-between" style="margin-bottom:12px">
        <div>
            <div class="gr-mono gr-quiet">{{ $order->so_number }}</div>
            <h1 class="gr-heading" style="font-size:22px;margin:4px 0">{{ $order->customer?->name }}</h1>
        </div>
        <a href="{{ route('portal.orders') }}" class="gr-btn">Back</a>
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="gr-card" style="margin-bottom:12px">
        <div class="gr-between">
            <span class="gr-pill {{ $order->status === \App\Enums\SalesOrderStatus::PENDING_APPROVAL ? 'warn' : '' }}">{{ $order->status?->value }}</span>
            <span class="gr-mono">{{ format_inr($order->grand_total) }}</span>
        </div>
        <div style="margin-top:12px"><x-order-stepper :order="$order" /></div>
        @if ($why)
            <div class="gr-risk-strip" style="margin-bottom:0;margin-top:12px">{{ $why }}</div>
        @endif
    </div>

    <div class="gr-table-wrap" style="margin-bottom:12px">
        <table class="gr-table">
            <thead><tr><th>Product</th><th>Qty</th><th>Rate</th><th>Total</th></tr></thead>
            <tbody>
                @foreach ($order->lines as $line)
                    <tr>
                        <td>{{ $line->product?->item_code }}</td>
                        <td class="gr-mono">{{ $line->qty }}</td>
                        <td class="gr-mono">{{ format_inr($line->rate) }}</td>
                        <td class="gr-mono">{{ format_inr($line->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($order->approvalRequests->isNotEmpty())
        <div class="gr-card" style="margin-bottom:12px">
            <div class="gr-kpi-label" style="margin-bottom:8px">Approvals</div>
            @foreach ($order->approvalRequests->sortBy('created_at') as $req)
                <div class="portal-row">
                    <div>
                        <strong style="font-size:13px">{{ $req->type->value }}</strong>
                        <div class="gr-muted" style="font-size:11px">{{ $req->created_at?->format('d M H:i') }}</div>
                    </div>
                    <span class="gr-pill {{ str_starts_with($req->status->value, 'PENDING') ? 'warn' : (in_array($req->status->value, ['REJECTED','SENT_BACK'], true) ? 'danger' : '') }}">{{ $req->status->value }}</span>
                </div>
            @endforeach
        </div>
    @endif

    @if ($canCancel)
        <button type="button" class="gr-btn danger" wire:click="cancel" wire:confirm="Cancel this order?">Cancel order</button>
    @endif
</section>

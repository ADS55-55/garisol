<section class="portal-pad">
    <section class="portal-flow">
        <div class="portal-flow-head">
            <a href="{{ route('portal.customers.show', $customer) }}" class="portal-back" wire:navigate>
                <i data-lucide="arrow-left"></i> {{ $customer->name }}
            </a>
            <div class="portal-step-meta">Existing customer · Collect payment</div>
            <h1 class="portal-flow-title">Collect payment</h1>
            <p class="portal-flow-sub">Pick a running order for {{ $customer->name }}, then record how you collected.</p>
        </div>

        <div class="portal-flow-card" style="display:grid;gap:14px">
            <div class="portal-flow-field">
                <label class="gr-label" for="orderSearch">Find order</label>
                <div class="leads-search-wrap" style="width:100%;flex:none;margin:0">
                    <i data-lucide="search"></i>
                    <input
                        id="orderSearch"
                        type="search"
                        class="leads-search"
                        placeholder="Search order ID…"
                        wire:model.live.debounce.300ms="orderSearch"
                    >
                </div>
            </div>

            <div class="portal-list" style="gap:8px">
                @forelse ($orders as $order)
                    <button
                        type="button"
                        class="portal-outcome {{ $selectedOrderId === $order->id ? 'is-selected' : '' }}"
                        style="width:100%;text-align:left"
                        wire:click="selectOrder({{ $order->id }})"
                    >
                        <span class="portal-outcome-icon"><i data-lucide="scroll-text"></i></span>
                        <span class="portal-outcome-text">
                            <strong class="gr-mono">{{ $order->so_number }}</strong>
                            <small>{{ $order->status?->value }} · {{ format_inr($order->grand_total) }} · {{ $order->order_date?->format('d M Y') }}</small>
                        </span>
                    </button>
                @empty
                    <div class="gr-muted" style="font-size:13px">No matching orders for this customer.</div>
                @endforelse
            </div>

            @if ($selectedOrder)
                <div class="gr-flash" style="margin:0">
                    Selected {{ $selectedOrder->so_number }}. Payment method & amount capture comes next — framework only for now.
                </div>
                <button type="button" class="gr-btn primary" disabled style="opacity:.7">Continue (coming next)</button>
            @endif
        </div>
    </section>
</section>

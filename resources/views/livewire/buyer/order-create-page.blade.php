<section class="buyer-page">
    <div class="buyer-hero">
        <div>
            <h1 class="buyer-title">Place new order</h1>
            <p class="buyer-sub">{{ $buyer->name }} · {{ $buyer->customer_code }} · rates locked to your effective price</p>
        </div>
        <div class="buyer-credit-pill {{ ($snapshot['available_credit'] ?? 0) < 0 ? 'is-warn' : '' }}">
            Available credit <strong>{{ format_inr($snapshot['available_credit'] ?? 0) }}</strong>
        </div>
    </div>

    <div class="buyer-panel" style="display:grid;gap:14px">
        <div style="display:grid;grid-template-columns:180px 1fr;gap:12px">
            <div>
                <label class="gr-label">Order date</label>
                <input type="date" class="gr-input" wire:model.live="orderDate">
                @error('order_date') <div class="gr-error">{{ $message }}</div> @enderror
            </div>
            <div>
                <label class="gr-label">Remarks</label>
                <input type="text" class="gr-input" wire:model="remarks" placeholder="Optional note">
            </div>
        </div>

        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th style="width:110px">Qty</th>
                        <th style="width:90px">UOM</th>
                        <th style="width:120px">Rate</th>
                        <th style="width:80px">GST</th>
                        <th style="width:48px"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lines as $i => $line)
                        <tr wire:key="buyer-line-{{ $i }}">
                            <td>
                                <select class="gr-input" wire:model.live="lines.{{ $i }}.product_id">
                                    <option value="">Select product…</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->item_code }} — {{ $product->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input type="number" min="0.001" step="any" class="gr-input" wire:model.live="lines.{{ $i }}.qty"></td>
                            <td class="gr-mono">{{ $line['uom'] ?: '—' }}</td>
                            <td class="gr-mono" style="color:var(--green-light)">{{ $line['rate'] !== null ? format_inr($line['rate']) : '—' }}</td>
                            <td class="gr-mono">{{ $line['gst_rate_pct'] !== null ? rtrim(rtrim(number_format((float) $line['gst_rate_pct'], 2), '0'), '.').'%' : '—' }}</td>
                            <td>
                                <button type="button" class="gr-icon-btn" wire:click="removeLine({{ $i }})" title="Remove">
                                    <i data-lucide="x"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @error('lines') <div class="gr-error">{{ $message }}</div> @enderror
        @error('lines.0.product_id') <div class="gr-error">{{ $message }}</div> @enderror

        <div class="gr-between" style="flex-wrap:wrap;gap:10px">
            <button type="button" class="gr-btn" wire:click="addLine">+ Add line</button>
            <div class="buyer-order-totals">
                <div><span>Taxable</span><strong>{{ format_inr($subtotal) }}</strong></div>
                <div><span>GST</span><strong>{{ format_inr($gst) }}</strong></div>
                <div><span>Total</span><strong>{{ format_inr($grand) }}</strong></div>
            </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:8px">
            <a href="{{ route('buyer.home') }}" class="gr-btn" wire:navigate>Cancel</a>
            <button type="button" class="gr-btn primary" wire:click="place" wire:loading.attr="disabled">Place order</button>
        </div>
    </div>
</section>

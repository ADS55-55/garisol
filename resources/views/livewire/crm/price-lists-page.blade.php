<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Price Lists</h1>
            <p class="gr-subheading">All customer special rates in one place. New rates go to approval.</p>
        </div>
        @if ($canRequest)
            <button type="button" class="gr-btn primary" wire:click="$set('showForm', true)">Request special rate</button>
        @endif
    </div>
    <x-inv-links :uses="['CTRL Products', 'CRM Customers']" :feeds="['CMD Approvals', 'OPS New order', 'Buyer portal rates']" />
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif
    <div class="inv-toolbar">
        <div class="inv-seg">
            @foreach (['all' => 'All', 'active' => 'Active', 'pending' => 'Pending', 'expiring' => 'Expiring in 30 days', 'expired' => 'Expired'] as $key => $label)
                <button type="button" class="{{ $filter === $key ? 'on' : '' }}" wire:click="$set('filter', '{{ $key }}')">{{ $label }}</button>
            @endforeach
        </div>
        <input class="gr-input" style="max-width:220px" placeholder="Customer or product" wire:model.live.debounce.300ms="search">
    </div>
    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead><tr><th>Customer</th><th>Product</th><th class="num">Standard</th><th class="num">Special</th><th class="num">vs standard</th><th>Valid from</th><th>Valid till</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($rows as $price)
                    @php
                        $standard = (float) ($price->product?->standard_price ?? 0);
                        $delta = $standard > 0 ? round(((float) $price->special_rate - $standard) / $standard * 100, 1) : null;
                    @endphp
                    <tr>
                        <td><b>{{ $price->customer?->name }}</b></td>
                        <td>{{ $price->product?->name }}</td>
                        <td class="num gr-muted">{{ $standard ? format_inr($standard) : '—' }}</td>
                        <td class="num"><b>{{ format_inr($price->special_rate) }}</b></td>
                        <td class="num">{{ $delta === null ? '—' : $delta.'%' }}</td>
                        <td>{{ $price->valid_from?->format('d M Y') ?: '—' }}</td>
                        <td>{{ $price->valid_to?->format('d M Y') ?: '—' }}</td>
                        <td><span class="gr-pill {{ $price->list_state === 'pending' ? 'warn' : ($price->list_state === 'expired' ? 'info' : '') }}">{{ ucfirst($price->list_state) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="gr-muted">No special rates in this view.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($showForm)
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;max-height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <strong style="font-size:18px">Request special rate</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('showForm', false)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body" style="min-height:0">
                <div class="inv-form">
                    <div>
                        <label class="gr-label">Customer</label>
                        <select class="gr-input" wire:model="form.customer_id">
                            <option value="">Select…</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="gr-label">Product</label>
                        <select class="gr-input" wire:model.live="form.product_id">
                            <option value="">Select…</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="gr-label">Standard / floor</label>
                        <input class="gr-input" readonly value="{{ $selectedProduct ? format_inr($selectedProduct->standard_price).' / '.format_inr($selectedProduct->floor_price) : '—' }}">
                    </div>
                    <div>
                        <label class="gr-label">Requested rate</label>
                        <input class="gr-input" type="number" step="0.01" wire:model="form.special_rate">
                    </div>
                    <div><label class="gr-label">Valid from</label><input class="gr-input" type="date" wire:model="form.valid_from"></div>
                    <div><label class="gr-label">Valid till</label><input class="gr-input" type="date" wire:model="form.valid_to"></div>
                    <div class="s2"><label class="gr-label">Reason</label><textarea class="gr-input" rows="3" wire:model="form.reason"></textarea></div>
                </div>
                @error('customer_id') <div class="gr-error">{{ $message }}</div> @enderror
                @error('product_id') <div class="gr-error">{{ $message }}</div> @enderror
                @error('special_rate') <div class="gr-error">{{ $message }}</div> @enderror
                <p class="gr-quiet" style="margin-top:12px">This goes to approval. Once approved it is the rate used on new orders, the field portal, and the buyer portal.</p>
            </div>
            <div class="inv-drawer-foot">
                <button type="button" class="gr-btn" wire:click="$set('showForm', false)">Cancel</button>
                <button type="button" class="gr-btn primary" wire:click="save">Submit</button>
            </div>
        </aside>
    @endif
</section>

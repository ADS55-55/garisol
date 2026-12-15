<section class="gr-content pl-page">
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif

    @if ($scope === 'master')
    <div class="pl-kpis">
            <button type="button" class="{{ $filter === 'all' ? 'on' : '' }}" wire:click="$set('filter', 'all')">
                <span>All products</span><b>{{ $totalCount }}</b><small>In this view</small>
            </button>
            <button type="button" class="{{ $filter === 'priced' ? 'on' : '' }}" wire:click="$set('filter', 'priced')">
                <span>Priced</span><b>{{ $pricedCount }}</b><small>Master rate set</small>
            </button>
            <button type="button" class="{{ $filter === 'attention' ? 'on' : '' }}" wire:click="$set('filter', 'attention')">
                <span>Need a price</span><b>{{ $attentionCount }}</b><small>No master rate yet</small>
            </button>
    </div>
    @endif

    <div class="pl-scopes">
        <button type="button" class="{{ $scope === 'master' ? 'on' : '' }}" wire:click="$set('scope', 'master')">Master rates</button>
        <button type="button" class="{{ $scope === 'customers' ? 'on' : '' }}" wire:click="$set('scope', 'customers')">Customer rates</button>
        @if ($scope === 'master')
            <label class="pl-cat">
                <span>Category</span>
                <select wire:change="setCategory($event.target.value)">
                    <option value="">All ({{ $categories->sum('products_count') }})</option>
                    @foreach ($categories as $cat)
                        @if ($cat->products_count > 0)
                            <option value="{{ $cat->id }}" @selected((string) $category === (string) $cat->id)>{{ $cat->name }} ({{ $cat->products_count }})</option>
                        @endif
                    @endforeach
                </select>
            </label>
        @endif
        <label class="pl-search">
            <i data-lucide="search"></i>
            <input placeholder="{{ $scope === 'master' ? 'Search code or name' : 'Search customer' }}" wire:model.live.debounce.300ms="search">
        </label>
        @if ($canRequest && $scope === 'customers')
            <button type="button" class="gr-btn primary" wire:click="$set('showForm', true)">Request a rate</button>
        @endif
    </div>

    @if ($scope === 'master')
        <div class="pl-grid">
            @forelse ($products as $product)
                @php $pricedCard = (float) $product->standard_price > 0; @endphp
                <article class="pl-card {{ $pricedCard ? 'is-priced' : 'needs-price' }}">
                    <div class="pl-card-top">
                        <div>
                            <div class="pl-code">{{ $product->item_code ?: '—' }}</div>
                            <div class="pl-sub">{{ $product->category?->name ?: 'Uncategorised' }}@if($product->subCategory) · {{ $product->subCategory->name }}@endif · {{ $product->name }}</div>
                        </div>
                        <span class="pl-badge {{ $pricedCard ? 'ok' : 'attn' }}">{{ $pricedCard ? 'Priced' : 'Needs price' }}</span>
                    </div>
                    <div class="pl-unit">Unit · <b>{{ $product->uom ?: '—' }}</b></div>
                    <div class="pl-preview {{ $pricedCard ? 'is-set' : 'is-empty' }}">
                        <b>{{ $pricedCard ? format_inr($product->standard_price) : '—' }}</b>
                        <span>{{ $pricedCard ? 'Master rate · all orders on this rate' : 'No master rate yet' }}</span>
                    </div>
                    <div class="pl-chips">
                        <span>Floor {{ format_inr($product->floor_price) }}</span>
                        @if ($product->gst_rate_pct !== null)
                            <span>GST {{ rtrim(rtrim((string) $product->gst_rate_pct, '0'), '.') }}%</span>
                        @endif
                    </div>
                    <div class="pl-foot">
                        <span>{{ $pricedCard ? 'Master rate' : 'Not set' }}</span>
                        @if ($canEditMaster)
                            <button type="button" class="gr-btn sm primary" wire:click="editMaster({{ $product->id }})">Set price</button>
                        @endif
                    </div>
                </article>
            @empty
                <div class="pl-empty">No products match this view.</div>
            @endforelse
        </div>

        <div class="pl-bottom">
            <x-data-table-pagination :paginator="$products" />
        </div>
    @else
        <div class="pl-grid">
            @forelse ($customers as $customer)
                @php $mode = $customer->price_mode ?: 'master'; @endphp
                <article class="pl-card">
                    <div class="pl-card-top">
                        <div>
                            <div class="pl-code">{{ $customer->name }}</div>
                            <div class="pl-sub">{{ $customer->customer_code }}</div>
                        </div>
                        <a href="{{ route('crm.customers.show', $customer) }}?tab=prices" class="pl-open">Open</a>
                    </div>
                    <div class="pl-modes">
                        <button type="button" class="{{ $mode === 'master' ? 'on' : '' }}" wire:click="setCustomerMode({{ $customer->id }}, 'master')" @if($mode !== 'master') wire:confirm="Change it to the master rate?" @endif>Master rate</button>
                        <button type="button" class="{{ $mode === 'master_custom' ? 'on' : '' }}" wire:click="setCustomerMode({{ $customer->id }}, 'master_custom')" @if($mode !== 'master_custom') wire:confirm="Change it to Master + custom?" @endif>Master + custom</button>
                        <button type="button" class="{{ $mode === 'custom' ? 'on' : '' }}" wire:click="setCustomerMode({{ $customer->id }}, 'custom')" @if($mode !== 'custom') wire:confirm="Are you sure you want to shift to Custom?" @endif>Custom rate</button>
                    </div>
                    <div class="pl-lines">
                        @forelse ($customer->prices->take(3) as $price)
                            <div><span>{{ $price->product?->name }}</span><b>{{ format_inr($price->special_rate) }}</b></div>
                        @empty
                            <div class="gr-muted">Uses the master rate on every product.</div>
                        @endforelse
                    </div>
                </article>
            @empty
                <div class="pl-empty">No customers match this view.</div>
            @endforelse
        </div>
    @endif

    @if ($editing)
        <div class="gr-modal-backdrop">
            <div class="gr-modal pl-modal" role="dialog" aria-modal="true" aria-labelledby="pl-set-title">
                <div class="gr-modal-head">
                    <div>
                        <strong id="pl-set-title">Set master rate</strong>
                        <p>{{ $editing->item_code }} · {{ $editing->name }}</p>
                    </div>
                    <button type="button" class="gr-icon-btn" wire:click="$set('editingId', null)" aria-label="Close"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body">
                    <p class="pl-modal-kicker">{{ $editing->category?->name ?: 'Uncategorised' }}</p>
                    <div class="pl-modal-grid">
                        <label>
                            <span>Master rate</span>
                            <div class="pl-rupee"><b>₹</b><input type="number" min="0" step="0.01" wire:model="editPrice" inputmode="decimal"></div>
                        </label>
                        <label>
                            <span>Floor</span>
                            <div class="pl-rupee"><b>₹</b><input type="number" min="0" step="0.01" wire:model="editFloor" inputmode="decimal"></div>
                        </label>
                    </div>
                    @error('standard_price') <div class="gr-error">{{ $message }}</div> @enderror
                    @error('floor_price') <div class="gr-error">{{ $message }}</div> @enderror
                    <p class="gr-quiet">Customers on the master rate use this. A customer who already has a custom line keeps that line.</p>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('editingId', null)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="saveMaster">Save prices</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showForm)
        <div class="gr-modal-backdrop">
            <div class="gr-modal" role="dialog" aria-modal="true">
                <div class="gr-modal-head">
                    <div>
                        <strong>Request a rate</strong>
                        <p>This goes to approval before it is used on orders.</p>
                    </div>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showForm', false)" aria-label="Close"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body">
                    <div class="pl-modal-grid">
                        <label class="span-2">
                            <span>Customer</span>
                            <select class="gr-input" wire:model="form.customer_id">
                                <option value="">Select…</option>
                                @foreach ($customerChoices as $customer)
                                    <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="span-2">
                            <span>Product</span>
                            <select class="gr-input" wire:model.live="form.product_id">
                                <option value="">Select…</option>
                                @foreach ($productChoices as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="span-2">
                            <span>Master / floor</span>
                            <input class="gr-input" readonly value="{{ $selectedProduct ? format_inr($selectedProduct->standard_price).' / '.format_inr($selectedProduct->floor_price) : '—' }}">
                        </label>
                        <label>
                            <span>Requested rate</span>
                            <div class="pl-rupee"><b>₹</b><input type="number" step="0.01" wire:model="form.special_rate"></div>
                        </label>
                        <label>
                            <span>Valid from</span>
                            <input class="gr-input" type="date" wire:model="form.valid_from">
                        </label>
                        <label class="span-2">
                            <span>Valid till</span>
                            <input class="gr-input" type="date" wire:model="form.valid_to">
                        </label>
                        <label class="span-2">
                            <span>Reason</span>
                            <textarea class="gr-input" rows="3" wire:model="form.reason"></textarea>
                        </label>
                    </div>
                    @error('customer_id') <div class="gr-error">{{ $message }}</div> @enderror
                    @error('product_id') <div class="gr-error">{{ $message }}</div> @enderror
                    @error('special_rate') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showForm', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save">Submit</button>
                </div>
            </div>
        </div>
    @endif
</section>

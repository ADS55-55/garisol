<section class="gr-content pl-page">
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif

    <div class="leads-kpi-grid buyer-kpi-grid">
        <button type="button" class="leads-kpi tone-open {{ $filter === 'all' ? 'is-active' : '' }}" wire:click="setFilter('all')">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">All products</span>
                <span class="leads-kpi-icon"><i data-lucide="layout-grid"></i></span>
            </div>
            <div class="leads-kpi-value">{{ number_format($totalCount) }}</div>
            <div class="leads-kpi-foot">{{ $filter === 'all' ? 'Showing now' : 'In this view' }}</div>
        </button>
        <button type="button" class="leads-kpi tone-converted {{ $filter === 'priced' ? 'is-active' : '' }}" wire:click="setFilter('priced')">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Base set</span>
                <span class="leads-kpi-icon"><i data-lucide="circle-check"></i></span>
            </div>
            <div class="leads-kpi-value">{{ number_format($pricedCount) }}</div>
            <div class="leads-kpi-foot">{{ $filter === 'priced' ? 'Showing now' : 'Selling floor is live' }}</div>
        </button>
        <button type="button" class="leads-kpi tone-hold {{ $filter === 'attention' ? 'is-active' : '' }}" wire:click="setFilter('attention')">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Need a price</span>
                <span class="leads-kpi-icon"><i data-lucide="triangle-alert"></i></span>
            </div>
            <div class="leads-kpi-value">{{ number_format($attentionCount) }}</div>
            <div class="leads-kpi-foot">{{ $filter === 'attention' ? 'Showing now' : 'No base yet' }}</div>
        </button>
    </div>

    <div class="pl-toolbar">
        <div class="pl-filters">
            <label>
                <span>Category</span>
                <select class="gr-input" wire:model.live="category">
                    <option value="">All categories</option>
                    @foreach ($categories as $cat)
                        @if ($cat->products_count > 0)
                            <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->products_count }})</option>
                        @endif
                    @endforeach
                </select>
            </label>
            @if ($subcategories->isNotEmpty())
                <label>
                    <span>Subcategory</span>
                    <select class="gr-input" wire:model.live="subcategory">
                        <option value="">All subcategories</option>
                        @foreach ($subcategories as $sub)
                            <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
        </div>
        <div class="leads-search-wrap">
            <i data-lucide="search"></i>
            <input class="leads-search" type="search" placeholder="Search code or name" wire:model.live.debounce.300ms="search">
        </div>
    </div>

    <div class="pl-grid">
        @forelse ($products as $product)
            @php $pricedCard = (float) $product->standard_price > 0; @endphp
            <article class="pl-card {{ $pricedCard ? 'is-priced' : 'needs-price' }}">
                <div class="pl-card-top">
                    <div>
                        <div class="pl-code">{{ $product->item_code ?: '—' }}</div>
                        <div class="pl-sub">{{ $product->category?->name ?: 'Uncategorised' }}@if($product->subCategory) · {{ $product->subCategory->name }}@endif · {{ $product->name }}</div>
                    </div>
                    <span class="pl-badge {{ $pricedCard ? 'ok' : 'attn' }}">{{ $pricedCard ? 'Base set' : 'Needs price' }}</span>
                </div>
                <div class="pl-unit">Unit · <b>{{ $product->uom ?: '—' }}</b></div>
                <div class="pl-preview {{ $pricedCard ? 'is-set' : 'is-empty' }}">
                    <b>{{ $pricedCard ? format_inr($product->standard_price) : '—' }}</b>
                    <span>{{ $pricedCard ? 'Base selling price · an order has to sit above this' : 'No base selling price yet' }}</span>
                </div>
                <div class="pl-chips">
                    @if ($product->gst_rate_pct !== null)
                        <span>GST {{ rtrim(rtrim((string) $product->gst_rate_pct, '0'), '.') }}%</span>
                    @endif
                </div>
                <div class="pl-foot">
                    <span>{{ $pricedCard ? 'Buyer base' : 'Not set' }}</span>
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

    @if ($editing)
        <div class="gr-modal-backdrop" wire:click.self="$set('editingId', null)">
            <div class="gr-modal pl-modal" role="dialog" aria-modal="true" aria-labelledby="pl-set-title" wire:click.stop>
                <div class="gr-modal-head">
                    <div>
                        <strong id="pl-set-title">Set price</strong>
                        <p>{{ $editing->item_code }} · {{ $editing->name }}</p>
                    </div>
                    <button type="button" class="gr-icon-btn" wire:click="$set('editingId', null)" aria-label="Close"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body pl-modal-body">
                    <label class="pl-amount">
                        <span>Base price</span>
                        <div class="pl-rupee">
                            <b>₹</b>
                            <input type="text" inputmode="decimal" autocomplete="off" wire:model="editPrice">
                        </div>
                    </label>
                    @error('standard_price') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('editingId', null)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="saveMaster">Save</button>
                </div>
            </div>
        </div>
    @endif
</section>

<section class="gr-content so-create">
    <div style="margin-bottom:14px">
        <a href="{{ route('ops.orders') }}" class="gr-btn">Back</a>
    </div>

    <div class="gr-card" style="margin-bottom:16px;display:grid;gap:14px">
        <div style="display:grid;grid-template-columns:2fr 1fr 1fr;gap:12px">
            <div>
                <label class="gr-label">Customer</label>
                <select class="gr-input" wire:model.live="customerId">
                    <option value="">Select customer…</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->customer_code }} — {{ $c->name }}{{ $c->in_main_book ? '' : ' · CRM · 100% advance' }}</option>
                    @endforeach
                </select>
                @error('customer_id') <div class="gr-error">{{ $message }}</div> @enderror
            </div>
            <div>
                <label class="gr-label">Order date</label>
                <input type="date" class="gr-input" wire:model.live="orderDate">
                @error('order_date') <div class="gr-error">{{ $message }}</div> @enderror
            </div>
            <div>
                <label class="gr-label">Tax mode</label>
                <select class="gr-input" wire:model.live="taxMode">
                    <option value="cgst_sgst">CGST + SGST</option>
                    <option value="igst">IGST</option>
                    <option value="none">No tax</option>
                </select>
            </div>
        </div>
        <div>
            <label class="gr-label">Remarks</label>
            <input class="gr-input" wire:model="remarks" placeholder="Optional">
        </div>

        @if ($customerId)
            <div class="gr-credit-bar {{ $creditTone }}">
                <div class="gr-between" style="margin-bottom:8px">
                    <span class="gr-kpi-label">Credit check</span>
                    <span class="gr-mono" style="font-size:12px">{{ $usagePct }}% of limit</span>
                </div>
                <div class="gr-progress" style="height:8px;margin-bottom:10px">
                    <span style="width:{{ min(100, $usagePct) }}%;background:{{ $creditTone === 'danger' ? 'var(--danger)' : ($creditTone === 'warn' ? 'var(--warning)' : 'var(--green)') }}"></span>
                </div>
                <div class="gr-row" style="flex-wrap:wrap;font-size:12px;gap:16px">
                    <span>Exposure (invoices + open orders) <strong>{{ format_inr($creditInfo['outstanding']) }}</strong></span>
                    <span>This order <strong>{{ format_inr($orderTotal) }}</strong></span>
                    <span>Projected <strong>{{ format_inr($projected) }}</strong></span>
                    <span>Limit <strong>{{ format_inr($creditInfo['credit_limit']) }}</strong></span>
                    <span>Available <strong class="{{ $creditInfo['available_credit'] < 0 ? 'gr-negative' : '' }}">{{ format_inr($creditInfo['available_credit']) }}</strong></span>
                    @if ($creditInfo['overdue_days'] > 0)
                        <span class="gr-pill warn">Overdue {{ $creditInfo['overdue_days'] }}d</span>
                    @endif
                    @if ($creditTone === 'danger')
                        <span class="gr-pill danger">CREDIT_BREACH on submit</span>
                    @elseif ($creditTone === 'warn')
                        <span class="gr-pill warn">Near limit (≥90%)</span>
                    @endif
                </div>
            </div>
        @endif
    </div>

    @php
        $draftCategory = (string) ($draft['category_id'] ?? '');
        $draftSub = (string) ($draft['sub_category_id'] ?? '');
        $draftSubs = $draftCategory !== ''
            ? ($categories->firstWhere('id', (int) $draftCategory)?->children ?? collect())
            : collect();
        $draftProducts = $products
            ->when($draftCategory !== '', fn ($rows) => $rows->where('category_id', (int) $draftCategory))
            ->when($draftSub !== '', fn ($rows) => $rows->where('sub_category_id', (int) $draftSub))
            ->values();
        $styleTerm = mb_strtolower(trim((string) ($draft['style_query'] ?? '')));
        $styleMatches = $draftProducts->filter(function ($product) use ($styleTerm) {
            if ($styleTerm === '') {
                return true;
            }
            return str_contains(mb_strtolower($product->item_code), $styleTerm)
                || str_contains(mb_strtolower($product->name), $styleTerm);
        })->take(12);
        $draftProduct = $products->firstWhere('id', (int) ($draft['product_id'] ?? 0));
        $draftPacks = $draftProduct?->packSizes ?? collect();
        $chosenPack = $draftPacks->firstWhere('id', (int) ($draft['pack_size_id'] ?? 0));
        $packReady = $draftProduct && ($draftPacks->isEmpty() || $chosenPack);
        $comingQty = $chosenPack
            ? (float) $chosenPack->quantity * (float) ($draft['pack_count'] ?? 0)
            : (float) ($draft['pack_count'] ?? 0);
    @endphp
    <div class="so-builder">
        <div class="so-style">
            <select class="gr-input" wire:model.live="draft.category_id">
                <option value="">Category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            <select class="gr-input" wire:model.live="draft.sub_category_id">
                <option value="">Subcategory</option>
                @foreach ($draftSubs as $sub)
                    <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                @endforeach
            </select>
            <div class="gi-combo" x-data="{ open: false }" @click.outside="open = false">
                <input class="gr-input" wire:model.live.debounce.200ms="draft.style_query" placeholder="Style code" autocomplete="off" @focus="open = true" @input="open = true">
                <div class="gi-combo-list" x-show="open" x-cloak>
                    @forelse ($styleMatches as $product)
                        <button type="button" wire:click="pickStyle({{ $product->id }})" @click="open = false">
                            <b>{{ $product->item_code }}</b>
                            <span>{{ $product->name }}</span>
                        </button>
                    @empty
                        <div class="gi-combo-empty">No styles match</div>
                    @endforelse
                </div>
            </div>
        </div>
        @error('draft.product_id') <div class="gr-error">{{ $message }}</div> @enderror

        @if ($draftProduct)
            @if ($draftPacks->count() > 1)
                <div class="so-packs">
                    @foreach ($draftPacks as $pack)
                        <button type="button" class="{{ (string) ($draft['pack_size_id'] ?? '') === (string) $pack->id ? 'on' : '' }}" wire:click="choosePack('{{ $pack->id }}')">{{ $pack->label }}</button>
                    @endforeach
                </div>
            @elseif ($draftPacks->count() === 1)
                <div class="so-packs">
                    <span class="on">{{ $draftPacks->first()->label }}</span>
                </div>
            @endif
            @error('draft.pack_size_id') <div class="gr-error">{{ $message }}</div> @enderror

            @if ($packReady && $packBatches->isNotEmpty())
                <div class="so-lots">
                    @foreach ($packBatches as $lot)
                        <button type="button" class="{{ (int) ($draft['batch_id'] ?? 0) === (int) $lot['id'] ? 'on' : '' }}" wire:click="chooseBatch({{ $lot['id'] }})">
                            <b>{{ $lot['batch_no'] }}</b>
                            <span>{{ rtrim(rtrim(number_format($lot['available'], 3, '.', ''), '0'), '.') }} {{ $draft['uom'] ?: 'kg' }}</span>
                            <span>{{ $lot['expiry'] ?: 'No expiry' }}</span>
                        </button>
                    @endforeach
                </div>
                @error('draft.batch_id') <div class="gr-error">{{ $message }}</div> @enderror
            @elseif ($packReady)
                <p class="gr-quiet" style="margin:10px 0 0">No saleable batches in this packing.</p>
            @endif

            @if ($packReady)
                <div class="so-add">
                    <label>
                        <span>How many</span>
                        <input class="gr-input" type="number" min="0" step="1" wire:model.live="draft.pack_count" placeholder="0">
                        @error('draft.pack_count') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span>Quantity</span>
                        <input class="gr-input" value="{{ $comingQty > 0 ? rtrim(rtrim(number_format($comingQty, 3, '.', ''), '0'), '.').' '.($draft['uom'] ?: 'kg') : '—' }}" disabled>
                    </label>
                    <label>
                        <span>Rate</span>
                        <input class="gr-input" type="number" min="0" step="0.01" wire:model.live="draft.rate" placeholder="0.00">
                        @error('draft.rate') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <button type="button" class="gr-btn primary" wire:click="addToList">Add to list</button>
                </div>
                @if ($draft['effective_price'] !== null)
                    <p class="gr-quiet">Base selling price {{ format_inr($draft['effective_price'] ?? $draft['floor_price']) }} · quote above this</p>
                @endif
            @endif
        @endif
    </div>

    <div class="gr-table-wrap" style="margin-bottom:16px">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Packing</th>
                    <th>Qty</th>
                    <th>Unit</th>
                    <th>Rate</th>
                    <th>Base price</th>
                    <th>GST</th>
                    <th>Line total</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($lines as $i => $line)
                    @php $hint = $lineHints[$i] ?? []; @endphp
                    <tr wire:key="so-line-{{ $i }}" class="{{ ($hint['needs_approval'] ?? false) ? 'gr-row-warn' : '' }}">
                        <td>
                            <b>{{ $line['style'] ?? 'Style' }}</b>
                            @if (! empty($line['batch_no']))
                                <div class="gr-quiet">Batch {{ $line['batch_no'] }}</div>
                            @endif
                            @if ($hint['blocked'] ?? false)
                                <div class="gr-inline-banner">Has to sit above the base selling price</div>
                            @endif
                        </td>
                        <td>{{ $line['pack_label'] ?? '—' }}@if (! empty($line['pack_count'])) · {{ rtrim(rtrim(number_format((float) $line['pack_count'], 3, '.', ''), '0'), '.') }}@endif</td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) ($line['qty'] ?? 0), 3, '.', ''), '0'), '.') }}</td>
                        <td>{{ $line['uom'] ?: '—' }}</td>
                        <td>{{ format_inr($line['rate'] ?? 0) }}</td>
                        <td style="font-size:11px">
                            @if ($line['effective_price'] !== null || $line['floor_price'] !== null)
                                <div>{{ format_inr($line['effective_price'] ?? $line['floor_price']) }}</div>
                                <div class="gr-muted">Quote above this</div>
                            @else
                                <span class="gr-quiet">No base</span>
                            @endif
                        </td>
                        <td style="font-size:11px;white-space:nowrap">
                            @if (($hint['mode'] ?? '') === 'none')
                                <div class="gr-muted">No tax</div>
                            @elseif (($line['gst_rate_pct'] ?? null) !== null)
                                <div>{{ $line['gst_rate_pct'] }}%</div>
                                @if (($hint['mode'] ?? '') === 'igst')
                                    <div class="gr-muted">IGST {{ format_inr($hint['igst'] ?? 0) }}</div>
                                @else
                                    <div class="gr-muted">C {{ format_inr($hint['cgst'] ?? 0) }} / S {{ format_inr($hint['sgst'] ?? 0) }}</div>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td class="gr-mono">{{ format_inr($hint['total'] ?? 0) }}</td>
                        <td>
                            <button type="button" class="gr-btn" style="height:28px;padding:0 8px" wire:click="removeLine({{ $i }})">×</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="gr-quiet">Nothing added yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @teleport('body')
        <div class="gi-actionbar">
            <span class="gi-action-note">{{ count($lines) }} {{ count($lines) === 1 ? 'line' : 'lines' }} · Taxable {{ format_inr($runningTaxable) }} · GST {{ format_inr($runningGst) }} · <b style="color:#fff">{{ format_inr($orderTotal) }}</b></span>
            <div>
                @if ($priceBlocked)
                    <span class="gr-quiet" style="margin-right:10px">Raise the rate above base to place</span>
                @endif
                @error('lines') <span class="gr-error" style="margin-right:10px">{{ $message }}</span> @enderror
                <button type="button" class="gr-btn primary" wire:click="place" wire:loading.attr="disabled" wire:target="place" @disabled($priceBlocked || count($lines) === 0)>Place order</button>
            </div>
        </div>
    @endteleport
</section>

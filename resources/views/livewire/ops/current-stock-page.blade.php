<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <h1 class="gr-heading">Current Stock</h1>
            <p class="gr-subheading">Batch positions — qty_available is ledger-backed, never recomputed here.</p>
        </div>
        @if(auth()->user()->can('inventory.approve') || auth()->user()->hasRole('ADMIN') || auth()->user()->user_type?->value === 'ADMIN')
            <button type="button" class="gr-btn" wire:click="runSweep" wire:confirm="Mark all past-expiry batches as EXPIRED?">Run sweep</button>
        @endif
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="gr-grid-4" style="margin-bottom:16px">
        <div class="gr-card">
            <div class="gr-kpi-label">Low stock</div>
            <div class="gr-kpi-value" style="font-size:28px;color:{{ $lowStockCount ? 'var(--warning)' : 'inherit' }}">{{ $lowStockCount }}</div>
        </div>
    </div>

    <div class="gr-tabs">
        <button type="button" class="gr-tab {{ $tab === 'stock' ? 'active' : '' }}" wire:click="setTab('stock')">Stock</button>
        <button type="button" class="gr-tab {{ $tab === 'quarantine' ? 'active' : '' }}" wire:click="setTab('quarantine')">Quarantine</button>
    </div>

    @if ($tab === 'stock')
        <div class="gr-row" style="margin-bottom:12px;flex-wrap:wrap">
            @foreach ($categories as $category)
                <button type="button" class="gr-btn {{ $filterCategory == $category->id ? 'primary' : '' }}" wire:click="$set('filterCategory', '{{ $filterCategory == $category->id ? '' : $category->id }}')">{{ $category->name }}</button>
            @endforeach
            <select class="gr-input sm" style="width:160px" wire:model.live="filterWarehouse">
                <option value="">All warehouses</option>
                @foreach ($warehouses as $wh)
                    <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                @endforeach
            </select>
            <label class="gr-row" style="font-size:12px"><input type="checkbox" class="gr-check" wire:model.live="expiring90"> Expiring 90d</label>
            <label class="gr-row" style="font-size:12px"><input type="checkbox" class="gr-check" wire:model.live="belowReorder"> Below reorder</label>
        </div>
    @endif

    <x-data-table-toolbar :search="$search" :per-page="$perPage" />

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Batch</th>
                    <th class="gr-sortable" wire:click="sortBy('expiry_date')">Expiry</th>
                    <th>Location</th>
                    <th class="gr-sortable" wire:click="sortBy('qty_available')">Qty</th>
                    <th>Value</th>
                    <th>Status</th>
                    @if ($tab === 'quarantine')
                        <th></th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($batches as $batch)
                    @php
                        $days = $batch->expiry_date ? now()->startOfDay()->diffInDays($batch->expiry_date, false) : null;
                        $chip = $days === null ? '' : ($days > 180 ? '' : ($days >= 90 ? 'warn' : 'danger'));
                        $low = $lowStockProductIds->contains($batch->product_id);
                        $qty = $tab === 'quarantine' ? $batch->qty_quarantine : $batch->qty_available;
                        $value = (float) $qty * (float) $batch->unit_cost;
                    @endphp
                    <tr style="{{ $low && $tab === 'stock' ? 'box-shadow: inset 3px 0 0 var(--warning)' : '' }}">
                        <td class="gr-mono">{{ $batch->product?->item_code }}</td>
                        <td style="font-weight:600">{{ $batch->product?->name }} @if($low && $tab==='stock')<span class="gr-pill warn">Low</span>@endif</td>
                        <td class="gr-muted">{{ $batch->product?->category?->name }}</td>
                        <td class="gr-mono">{{ $batch->batch_no }}</td>
                        <td>
                            @if ($batch->expiry_date)
                                <span class="gr-pill {{ $chip }}">{{ $batch->expiry_date->format('d M Y') }} · {{ $days }}d</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="gr-muted">{{ $batch->location?->warehouse?->name }} / {{ $batch->location?->bin_code }}</td>
                        <td class="gr-mono">{{ $qty }}</td>
                        <td>{{ format_inr($value) }}</td>
                        <td><span class="gr-pill">{{ $batch->status?->value }}</span></td>
                        @if ($tab === 'quarantine')
                            <td>
                                <div class="gr-row" style="justify-content:flex-end">
                                    <button type="button" class="gr-btn" wire:click="qaRelease({{ $batch->id }})" wire:confirm="Release to AVAILABLE?">QA release</button>
                                    <button type="button" class="gr-btn danger" wire:click="openWriteOff({{ $batch->id }})">Write off</button>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="10" class="gr-muted">No batches.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$batches" />
</section>

@if ($writeOffBatchId)
    <div class="gr-modal-backdrop" wire:click.self="$set('writeOffBatchId', null)">
        <div class="gr-modal">
            <div class="gr-modal-head"><strong>Write off (approval)</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('writeOffBatchId', null)"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-modal-body">
                <div class="gr-risk-strip">Creates a STOCK_WRITEOFF approval. On approve, a negative WRITEOFF movement posts.</div>
                <label class="gr-label">Note</label>
                <textarea class="gr-input" wire:model="writeOffNote"></textarea>
                @error('writeOffNote') <div class="gr-error">{{ $message }}</div> @enderror
            </div>
            <div class="gr-modal-foot">
                <button type="button" class="gr-btn" wire:click="$set('writeOffBatchId', null)">Cancel</button>
                <button type="button" class="gr-btn danger" wire:click="submitWriteOff">Submit</button>
            </div>
        </div>
    </div>
@endif

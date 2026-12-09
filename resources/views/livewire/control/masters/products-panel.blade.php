<div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <x-data-table-toolbar :search="$search" :per-page="$perPage">
            <button type="button" class="gr-btn" wire:click="export">Export</button>
        @can('create', App\Models\Product::class)
            <button type="button" class="gr-btn" wire:click="template">Template</button>
            <button type="button" class="gr-btn" wire:click="openImport">Bulk import</button>
            <button type="button" class="gr-btn primary" wire:click="openCreate">Add</button>
        @endcan
    </x-data-table-toolbar>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('item_code')">Item</th>
                    <th class="gr-sortable" wire:click="sortBy('name')">Name</th>
                    <th>Category</th>
                    <th>Group</th>
                    <th>Pack sizes</th>
                    <th class="gr-sortable" wire:click="sortBy('standard_price')">Std / Floor</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td class="gr-mono">{{ $product->item_code }}</td>
                        <td style="font-weight:600">{{ $product->name }}</td>
                        <td class="gr-muted">{{ $product->category?->name }}</td>
                        <td class="gr-muted">{{ $product->chemicalGroup?->name ?: '—' }}</td>
                        <td class="gr-muted">{{ $product->packSizes->pluck('label')->implode(', ') ?: ($product->pack_size ?: '—') }}</td>
                        <td>{{ format_inr($product->standard_price) }} / {{ format_inr($product->floor_price) }}</td>
                        <td><span class="gr-pill {{ $product->is_active ? '' : 'danger' }}">{{ $product->is_active ? 'Active' : 'Discontinued' }}</span></td>
                        <td>
                            <div class="gr-row" style="justify-content:flex-end">
                                @can('update', $product)
                                    <button type="button" class="gr-btn" wire:click="openEdit({{ $product->id }})">Edit</button>
                                @endcan
                                @can('delete', $product)
                                    <button type="button" class="gr-btn danger" wire:click="delete({{ $product->id }})" wire:confirm="Discontinue this product?">Discontinue</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="gr-muted">No products yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$products" />

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal wide">
                <div class="gr-modal-head">
                    <strong>{{ $editingId ? 'Edit product' : 'New product' }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body">
                    <h3 class="gr-section-title">Identity</h3>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div>
                            <label class="gr-label">Item code</label>
                            <input class="gr-input" wire:model="form.item_code" readonly>
                            @error('item_code') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Product name</label>
                            <input class="gr-input" wire:model="form.name">
                            @error('name') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Internal reference</label>
                            <input class="gr-input" wire:model="form.internal_reference">
                        </div>
                        <div>
                            <label class="gr-label">Description</label>
                            <input class="gr-input" wire:model="form.description">
                        </div>
                    </div>

                    <h3 class="gr-section-title" style="margin-top:18px">Classification</h3>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div>
                            <label class="gr-label">Category</label>
                            <select class="gr-input" wire:model.live="form.category_id">
                                <option value="">Select…</option>
                                @foreach ($categories->whereNull('parent_id') as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }} ({{ $category->code_prefix }})</option>
                                @endforeach
                            </select>
                            @error('category_id') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Sub-category</label>
                            <select class="gr-input" wire:model="form.sub_category_id">
                                <option value="">—</option>
                                @foreach ($subcategories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="gr-label">Chemical group</label>
                            <select class="gr-input" wire:model="form.chemical_group_id">
                                <option value="">—</option>
                                @foreach ($groups as $group)
                                    <option value="{{ $group->id }}">{{ $group->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="gr-label">Product family</label>
                            <input class="gr-input" wire:model="form.product_family">
                        </div>
                        <div>
                            <label class="gr-label">Style code</label>
                            <input class="gr-input" wire:model="form.style_code">
                        </div>
                        <div>
                            <label class="gr-label">Unit of measure</label>
                            <select class="gr-input" wire:model="form.uom_id">
                                <option value="">Select…</option>
                                @foreach ($uoms as $uom)
                                    <option value="{{ $uom->id }}">{{ $uom->code }} — {{ $uom->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <h3 class="gr-section-title" style="margin-top:18px">Tax</h3>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div>
                            <label class="gr-label">HSN code</label>
                            <input class="gr-input" wire:model="form.hsn_code">
                            @error('hsn_code') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">GST rate</label>
                            <input class="gr-input" type="number" step="0.01" wire:model="form.gst_rate_pct">
                        </div>
                    </div>

                    <h3 class="gr-section-title" style="margin-top:18px">Packing sizes</h3>
                    <div class="gr-row" style="flex-wrap:wrap;margin-bottom:10px">
                        @foreach ([['5 kg', 5, 'KG'], ['20 kg', 20, 'KG'], ['25 kg', 25, 'KG'], ['150 kg', 150, 'KG']] as [$label, $qty, $unit])
                            <button type="button" class="gr-btn" wire:click="togglePreset('{{ $label }}', {{ $qty }}, '{{ $unit }}')">{{ $label }}</button>
                        @endforeach
                        <button type="button" class="gr-btn" wire:click="addPack">Custom</button>
                    </div>
                    @foreach ($packs as $index => $pack)
                        <div class="gr-row" style="margin-bottom:8px" wire:key="pack-{{ $index }}">
                            <input class="gr-input" placeholder="Label" wire:model="packs.{{ $index }}.label">
                            <input class="gr-input" type="number" step="0.001" placeholder="Qty" wire:model="packs.{{ $index }}.quantity" style="max-width:120px">
                            <input class="gr-input" placeholder="Unit" wire:model="packs.{{ $index }}.unit" style="max-width:100px">
                            <button type="button" class="gr-btn" wire:click="removePack({{ $index }})">Remove</button>
                        </div>
                    @endforeach

                    <h3 class="gr-section-title" style="margin-top:18px">Pricing</h3>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
                        <div>
                            <label class="gr-label">Standard selling price</label>
                            <input class="gr-input" type="number" step="0.01" wire:model="form.standard_price">
                            @error('standard_price') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Floor price</label>
                            <input class="gr-input" type="number" step="0.01" wire:model="form.floor_price">
                            @error('floor_price') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Landed cost</label>
                            <input class="gr-input" type="number" step="0.01" wire:model="form.landed_cost">
                        </div>
                    </div>

                    <h3 class="gr-section-title" style="margin-top:18px">Stock control</h3>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
                        <div>
                            <label class="gr-label">Reorder level</label>
                            <input class="gr-input" type="number" step="0.001" wire:model="form.reorder_level">
                        </div>
                        <div>
                            <label class="gr-label">Shelf life (days)</label>
                            <input class="gr-input" type="number" wire:model="form.shelf_life_days">
                        </div>
                        <div>
                            <label class="gr-label">Batch tracking</label>
                            <label class="gr-row" style="height:42px"><input type="checkbox" class="gr-check" wire:model="form.batch_tracked"> Track batches</label>
                        </div>
                    </div>

                    <h3 class="gr-section-title" style="margin-top:18px">Safety & media</h3>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div>
                            <label class="gr-label">Hazard class</label>
                            <select class="gr-input" wire:model="form.hazard_class">
                                @foreach ($hazards as $hazard)
                                    <option value="{{ $hazard->value }}">{{ $hazard->value }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="gr-label">Status</label>
                            <select class="gr-input" wire:model="form.status">
                                <option value="active">Active</option>
                                <option value="discontinued">Discontinued</option>
                            </select>
                        </div>
                        <div>
                            <label class="gr-label">Product image</label>
                            <input class="gr-input" type="file" accept="image/*" wire:model="image">
                        </div>
                        <div>
                            <label class="gr-label">MSDS</label>
                            <input class="gr-input" type="file" wire:model="msds">
                            @error('msds') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    @if ($editingId)
                        <h3 class="gr-section-title" style="margin-top:18px">Price history</h3>
                        <div class="gr-table-wrap">
                            <table class="gr-table">
                                <thead><tr><th>Effective from</th><th>Standard</th><th>Floor</th><th>Landed</th><th>Changed by</th></tr></thead>
                                <tbody>
                                    @forelse ($history as $row)
                                        <tr>
                                            <td>{{ $row->effective_from?->timezone('Asia/Kolkata')->format('d M Y') }}</td>
                                            <td>{{ format_inr($row->standard_price) }}</td>
                                            <td>{{ format_inr($row->floor_price) }}</td>
                                            <td>{{ $row->landed_cost !== null ? format_inr($row->landed_cost) : '—' }}</td>
                                            <td>{{ $row->changedBy?->name ?? '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="gr-muted">No price changes yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save">Save</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showImport)
        <div class="gr-modal-backdrop" wire:click.self="$set('showImport', false)">
            <div class="gr-modal wide">
                <div class="gr-modal-head">
                    <strong>Bulk import</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showImport', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body">
                    <p class="gr-muted" style="font-size:12px;margin-top:0">
                        Required columns: item_code, name, category_code, hsn_code, gst_rate_pct, uom, standard_price, floor_price, hazard_class.
                        Optional: reorder_level, batch_tracked, shelf_life_days.
                    </p>
                    <input class="gr-input" type="file" accept=".csv,.xlsx,text/csv" wire:model="csv">
                    @error('csv') <div class="gr-error">{{ $message }}</div> @enderror

                    @if ($importErrors)
                        <div class="gr-table-wrap" style="margin-top:16px">
                            <table class="gr-table">
                                <thead><tr><th>Row</th><th>Errors</th></tr></thead>
                                <tbody>
                                    @foreach ($importErrors as $error)
                                        <tr>
                                            <td class="gr-mono">{{ $error['row'] }}</td>
                                            <td class="gr-negative">{{ implode('; ', $error['messages']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showImport', false)">Cancel</button>
                    <button type="button" class="gr-btn" wire:click="previewImport" wire:loading.attr="disabled">Validate</button>
                    <button type="button" class="gr-btn primary" wire:click="commitImport" @disabled($importRows === [])>Import valid rows</button>
                </div>
            </div>
        </div>
    @endif
</div>

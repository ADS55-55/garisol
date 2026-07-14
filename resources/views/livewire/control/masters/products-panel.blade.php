<div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <x-data-table-toolbar :search="$search" :per-page="$perPage">
        <button type="button" class="gr-btn" wire:click="export">Export CSV</button>
        @can('create', App\Models\Product::class)
            <button type="button" class="gr-btn" wire:click="openImport">Import CSV</button>
            <button type="button" class="gr-btn primary" wire:click="openCreate">New product</button>
        @endcan
    </x-data-table-toolbar>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('item_code')">Item</th>
                    <th class="gr-sortable" wire:click="sortBy('name')">Name</th>
                    <th>Category</th>
                    <th>HSN</th>
                    <th>GST%</th>
                    <th>UoM</th>
                    <th class="gr-sortable" wire:click="sortBy('standard_price')">Std</th>
                    <th class="gr-sortable" wire:click="sortBy('floor_price')">Floor</th>
                    <th class="gr-sortable" wire:click="sortBy('reorder_level')">Reorder</th>
                    <th>Hazard</th>
                    <th>Batch</th>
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
                        <td class="gr-mono">{{ $product->hsn_code }}</td>
                        <td>{{ $product->gst_rate_pct }}</td>
                        <td>{{ $product->uom }}</td>
                        <td>{{ format_inr($product->standard_price) }}</td>
                        <td>{{ format_inr($product->floor_price) }}</td>
                        <td class="gr-mono">{{ $product->reorder_level }}</td>
                        <td>
                            @if ($product->hazard_class?->value === 'NONE')
                                <span class="gr-pill">NONE</span>
                            @else
                                <span class="gr-pill warn">{{ $product->hazard_class?->value }}</span>
                            @endif
                        </td>
                        <td>{{ $product->batch_tracked ? 'Yes' : 'No' }}</td>
                        <td><span class="gr-pill {{ $product->is_active ? '' : 'danger' }}">{{ $product->is_active ? 'Active' : 'Off' }}</span></td>
                        <td>
                            <div class="gr-row" style="justify-content:flex-end">
                                @can('update', $product)
                                    <button type="button" class="gr-btn" wire:click="openEdit({{ $product->id }})">Edit</button>
                                @endcan
                                @can('delete', $product)
                                    <button type="button" class="gr-btn danger" wire:click="delete({{ $product->id }})" wire:confirm="Soft-delete this product?">Delete</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="13" class="gr-muted">No products yet.</td></tr>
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
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div>
                            <label class="gr-label">Category</label>
                            <select class="gr-input" wire:model.live="form.category_id">
                                <option value="">Select…</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }} ({{ $category->code_prefix }})</option>
                                @endforeach
                            </select>
                            @error('category_id') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Item code</label>
                            <input class="gr-input" wire:model="form.item_code">
                            @error('item_code') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div style="grid-column:1 / -1">
                            <label class="gr-label">Name</label>
                            <input class="gr-input" wire:model="form.name">
                            @error('name') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">HSN</label>
                            <input class="gr-input" wire:model="form.hsn_code">
                        </div>
                        <div>
                            <label class="gr-label">GST %</label>
                            <input class="gr-input" type="number" step="0.01" wire:model="form.gst_rate_pct">
                        </div>
                        <div>
                            <label class="gr-label">UoM</label>
                            <select class="gr-input" wire:model="form.uom">
                                @forelse ($uoms as $uom)
                                    <option value="{{ $uom->code }}">{{ $uom->code }} — {{ $uom->name }}</option>
                                @empty
                                    <option value="KG">KG</option>
                                    <option value="LTR">LTR</option>
                                    <option value="PCS">PCS</option>
                                @endforelse
                            </select>
                        </div>
                        <div>
                            <label class="gr-label">Pack size</label>
                            <input class="gr-input" wire:model="form.pack_size">
                        </div>
                        <div>
                            <label class="gr-label">Standard price</label>
                            <input class="gr-input" type="number" step="0.01" wire:model="form.standard_price">
                        </div>
                        <div>
                            <label class="gr-label">Floor price</label>
                            <input class="gr-input" type="number" step="0.01" wire:model="form.floor_price">
                        </div>
                        <div>
                            <label class="gr-label">Purchase cost</label>
                            <input class="gr-input" type="number" step="0.01" wire:model="form.purchase_cost">
                        </div>
                        <div>
                            <label class="gr-label">Reorder level</label>
                            <input class="gr-input" type="number" step="0.001" wire:model="form.reorder_level">
                        </div>
                    </div>

                    <h3 class="gr-section-title" style="margin-top:22px">Chemical properties</h3>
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
                            <label class="gr-label">Shelf life (days)</label>
                            <input class="gr-input" type="number" wire:model="form.shelf_life_days">
                        </div>
                        <div>
                            <label class="gr-label">MSDS upload</label>
                            <input class="gr-input" type="file" wire:model="msds">
                            @error('msds') <div class="gr-error">{{ $message }}</div> @enderror
                            <div wire:loading wire:target="msds" class="gr-quiet" style="font-size:11px;margin-top:4px">Uploading…</div>
                        </div>
                        <div>
                            <label class="gr-label">Options</label>
                            <label class="gr-row" style="height:42px"><input type="checkbox" class="gr-check" wire:model="form.batch_tracked"> Batch tracked</label>
                            <label class="gr-row"><input type="checkbox" class="gr-check" wire:model="form.is_active"> Active</label>
                        </div>
                    </div>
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
                    <strong>Import products CSV</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showImport', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body">
                    <p class="gr-muted" style="font-size:12px;margin-top:0">
                        Required columns: item_code, name, category_code, hsn_code, gst_rate_pct, uom, standard_price, floor_price, hazard_class.
                        Optional: reorder_level, batch_tracked, shelf_life_days.
                    </p>
                    <input class="gr-input" type="file" accept=".csv,text/csv" wire:model="csv">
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
                    <button type="button" class="gr-btn primary" wire:click="commitImport" @disabled($importErrors !== [] || $importRows === [])>Commit</button>
                </div>
            </div>
        </div>
    @endif
</div>

<section class="gr-content">
    <h1 class="gr-heading">GRN Inward</h1>
    <p class="gr-subheading">Receive stock into batches. Movements and qty_available update in one transaction.</p>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="gr-card" style="margin-bottom:16px;display:grid;gap:12px">
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px">
            <div>
                <label class="gr-label">GRN number</label>
                <input class="gr-input" value="{{ $header['grn_number'] }}" disabled style="opacity:.7">
            </div>
            <div>
                <label class="gr-label">Supplier invoice no</label>
                <input class="gr-input" wire:model="header.supplier_invoice_no">
                @error('supplier_invoice_no') <div class="gr-error">{{ $message }}</div> @enderror
            </div>
            <div>
                <label class="gr-label">Supplier invoice date</label>
                <input class="gr-input" type="date" wire:model="header.supplier_invoice_date">
            </div>
            <div>
                <label class="gr-label">Supplier</label>
                <select class="gr-input" wire:model="header.supplier_id">
                    <option value="">Select…</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                    @endforeach
                </select>
                @error('supplier_id') <div class="gr-error">{{ $message }}</div> @enderror
            </div>
            <div>
                <label class="gr-label">PO ref</label>
                <input class="gr-input" wire:model="header.po_ref">
            </div>
            <div>
                <label class="gr-label">Inspected by</label>
                <input class="gr-input" wire:model="header.inspected_by">
            </div>
        </div>
        <label class="gr-row" style="font-size:13px"><input type="checkbox" class="gr-check" wire:model="header.msds_verified"> MSDS verified</label>
        <div>
            <label class="gr-label">Condition note</label>
            <input class="gr-input" wire:model="header.condition_note">
        </div>
        <div>
            <label class="gr-label">Hazard override note</label>
            <input class="gr-input" wire:model="header.hazard_override_note" placeholder="Required only if product/location hazards conflict">
            @error('hazard_override_note') <div class="gr-error">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="gr-between" style="margin-bottom:10px">
        <div class="gr-kpi-label">Lines</div>
        <button type="button" class="gr-btn" wire:click="addLine">Add line</button>
    </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Batch</th>
                    <th>Mfg</th>
                    <th>Expiry</th>
                    <th>Received</th>
                    <th>Accepted</th>
                    <th>Rejected</th>
                    <th>Rate</th>
                    <th>Location</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lines as $i => $line)
                    <tr wire:key="grn-line-{{ $i }}">
                        <td style="min-width:180px">
                            <select class="gr-input sm" wire:model="lines.{{ $i }}.product_id">
                                <option value="">…</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->item_code }} — {{ $product->name }}</option>
                                @endforeach
                            </select>
                            @error('lines.'.$i.'.product_id') <div class="gr-error">{{ $message }}</div> @enderror
                        </td>
                        <td><input class="gr-input sm" style="width:100px" wire:model="lines.{{ $i }}.batch_no">@error('lines.'.$i.'.batch_no') <div class="gr-error">{{ $message }}</div> @enderror</td>
                        <td><input class="gr-input sm" type="date" style="width:120px" wire:model="lines.{{ $i }}.mfg_date"></td>
                        <td><input class="gr-input sm" type="date" style="width:120px" wire:model="lines.{{ $i }}.expiry_date">@error('lines.'.$i.'.expiry_date') <div class="gr-error">{{ $message }}</div> @enderror</td>
                        <td><input class="gr-input sm" style="width:80px" wire:model="lines.{{ $i }}.qty_received" readonly>@error('lines.'.$i.'.qty_received') <div class="gr-error">{{ $message }}</div> @enderror</td>
                        <td><input class="gr-input sm" style="width:80px" type="number" step="0.001" wire:model.live="lines.{{ $i }}.qty_accepted"></td>
                        <td><input class="gr-input sm" style="width:80px" type="number" step="0.001" wire:model.live="lines.{{ $i }}.qty_rejected"></td>
                        <td><input class="gr-input sm" style="width:90px" type="number" step="0.01" wire:model="lines.{{ $i }}.rate"></td>
                        <td style="min-width:160px">
                            <select class="gr-input sm" wire:model="lines.{{ $i }}.location_id">
                                <option value="">…</option>
                                @foreach ($locations as $loc)
                                    <option value="{{ $loc->id }}">{{ $loc->warehouse?->name }} / {{ $loc->bin_code }} ({{ $loc->hazard_class?->value }})</option>
                                @endforeach
                            </select>
                        </td>
                        <td><button type="button" class="gr-btn danger" wire:click="removeLine({{ $i }})">×</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="gr-row" style="margin-top:16px">
        @can('inventory.create')
            <button type="button" class="gr-btn primary" wire:click="save" wire:loading.attr="disabled">Post GRN</button>
        @endcan
        <span class="gr-quiet" style="font-size:12px">Entered by {{ auth()->user()->name }}</span>
    </div>
</section>

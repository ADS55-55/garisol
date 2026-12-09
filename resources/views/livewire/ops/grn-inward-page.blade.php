<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Inward (GRN)</h1>
            <p class="gr-subheading">Goods received. Accepted quantity becomes saleable stock. Rejected quantity stays in quarantine.</p>
        </div>
        @can('inventory.create')
            <button type="button" class="gr-btn primary" wire:click="$set('showForm', true)"><i data-lucide="plus"></i> New GRN</button>
        @endcan
    </div>
    <x-inv-links
        :uses="['CTRL Suppliers', 'Products', 'Warehouses & zones', 'Numbering series', 'OPS Invoices (returns)']"
        :feeds="['Current stock', 'Batches', 'Quarantine', 'Audit log']"
    />

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>GRN</th>
                    <th>Date</th>
                    <th>From</th>
                    <th>Reference</th>
                    <th class="num">Lines</th>
                    <th class="num">Accepted / rejected</th>
                    <th class="num">Value</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($grns as $grn)
                    @php
                        $accepted = (float) $grn->lines->sum('qty_accepted');
                        $rejected = (float) $grn->lines->sum('qty_rejected');
                        $value = $grn->lines->sum(fn ($line) => (float) $line->qty_accepted * (float) $line->rate);
                    @endphp
                    <tr wire:key="grn-{{ $grn->id }}">
                        <td class="gr-mono">{{ $grn->grn_number }}</td>
                        <td>{{ $grn->created_at?->timezone('Asia/Kolkata')->format('d M Y') }}</td>
                        <td><b>{{ $grn->supplier?->name }}</b></td>
                        <td class="gr-muted">{{ $grn->supplier_invoice_no ?: ($grn->po_ref ?: '—') }}</td>
                        <td class="num">{{ $grn->lines->count() }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format($accepted, 3, '.', ''), '0'), '.') }} / {{ rtrim(rtrim(number_format($rejected, 3, '.', ''), '0'), '.') }}</td>
                        <td class="num">{{ format_inr($value) }}</td>
                        <td><span class="gr-pill {{ $grn->status === 'DRAFT' ? 'warn' : '' }}">{{ ucfirst(strtolower($grn->status)) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="gr-muted">No goods receipts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($showForm || $errors->isNotEmpty())
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;max-height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <div>
                    <strong style="font-size:18px">New GRN</strong>
                    <div class="gr-mono">{{ $header['grn_number'] }}</div>
                </div>
                <button type="button" class="gr-icon-btn" wire:click="$set('showForm', false)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body" style="min-height:0">
                <div class="inv-form">
                    <div class="s2">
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
                        <label class="gr-label">Inward type</label>
                        <select class="gr-input" wire:model.live="header.inward_type">
                            <option value="own_manufacturing">Own manufacturing</option>
                            <option value="third_party">Third-party</option>
                            <option value="customer_return">Customer return against invoice</option>
                        </select>
                    </div>
                    @if (($header['inward_type'] ?? '') === 'customer_return')
                        <div>
                            <label class="gr-label">Return against invoice</label>
                            <input class="gr-input" type="number" wire:model="header.return_invoice_id" placeholder="Invoice id">
                            @error('return_invoice_id') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                    @endif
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
                        <label class="gr-label">PO reference</label>
                        <input class="gr-input" wire:model="header.po_ref">
                    </div>
                    <div>
                        <label class="gr-label">Inspected by</label>
                        <input class="gr-input" wire:model="header.inspected_by">
                    </div>
                    <div class="s2">
                        <label class="gr-label">Condition note</label>
                        <input class="gr-input" wire:model="header.condition_note">
                    </div>
                    <div class="s2">
                        <label class="gr-label">Hazard override note</label>
                        <input class="gr-input" wire:model="header.hazard_override_note" placeholder="Required only if product and location hazards conflict">
                        @error('hazard_override_note') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <label class="gr-row" style="font-size:13px"><input type="checkbox" class="gr-check" wire:model="header.msds_verified"> MSDS verified</label>
                    <div class="s2">
                        <label class="gr-label">Supporting document</label>
                        <input class="gr-input" type="file" wire:model="document">
                        @error('document') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="gr-between" style="margin:16px 0 10px">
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
                                <th>Pack</th>
                                <th>Zone</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lines as $i => $line)
                                <tr wire:key="grn-line-{{ $i }}">
                                    <td style="min-width:180px">
                                        <select class="gr-input" wire:model="lines.{{ $i }}.product_id">
                                            <option value="">…</option>
                                            @foreach ($products as $product)
                                                <option value="{{ $product->id }}">{{ $product->item_code }} — {{ $product->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('lines.'.$i.'.product_id') <div class="gr-error">{{ $message }}</div> @enderror
                                    </td>
                                    <td><input class="gr-input" wire:model="lines.{{ $i }}.batch_no">@error('lines.'.$i.'.batch_no') <div class="gr-error">{{ $message }}</div> @enderror</td>
                                    <td><input class="gr-input" type="date" wire:model="lines.{{ $i }}.mfg_date"></td>
                                    <td><input class="gr-input" type="date" wire:model="lines.{{ $i }}.expiry_date">@error('lines.'.$i.'.expiry_date') <div class="gr-error">{{ $message }}</div> @enderror</td>
                                    <td><input class="gr-input" wire:model="lines.{{ $i }}.qty_received" readonly>@error('lines.'.$i.'.qty_received') <div class="gr-error">{{ $message }}</div> @enderror</td>
                                    <td><input class="gr-input" type="number" step="0.001" wire:model.live="lines.{{ $i }}.qty_accepted"></td>
                                    <td><input class="gr-input" type="number" step="0.001" wire:model.live="lines.{{ $i }}.qty_rejected"></td>
                                    <td><input class="gr-input" type="number" step="0.01" wire:model="lines.{{ $i }}.rate"></td>
                                    <td style="min-width:140px">
                                        <input class="gr-input" type="number" step="0.001" placeholder="Size" wire:model="lines.{{ $i }}.pack_qty">
                                        <input class="gr-input" type="number" step="0.001" placeholder="Count" wire:model="lines.{{ $i }}.pack_count" style="margin-top:4px">
                                    </td>
                                    <td style="min-width:140px">
                                        <select class="gr-input" wire:model="lines.{{ $i }}.location_id">
                                            <option value="">…</option>
                                            @foreach ($locations as $loc)
                                                <option value="{{ $loc->id }}">{{ $loc->warehouse?->name }} / {{ $loc->bin_code }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><button type="button" class="gr-btn danger" wire:click="removeLine({{ $i }})">×</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="gr-quiet" style="margin-top:12px">Rejected quantity is posted to quarantine on the same batch. Entered by {{ auth()->user()->name }}.</p>
            </div>
            <div class="inv-drawer-foot">
                <button type="button" class="gr-btn" wire:click="$set('showForm', false)">Cancel</button>
                @can('inventory.create')
                    <button type="button" class="gr-btn primary" wire:click="save" wire:loading.attr="disabled">Post GRN</button>
                @endcan
            </div>
        </aside>
    @endif
</section>

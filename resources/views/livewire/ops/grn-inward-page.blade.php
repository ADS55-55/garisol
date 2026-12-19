<section class="gr-content gi-page {{ $pane === 'home' ? 'is-home' : '' }} {{ $pane === 'form' ? 'is-form' : '' }}">
    <div class="gi-backrow">
        @if ($pane === 'home')
            <a class="gr-btn" href="{{ route('inv.stock') }}">Back</a>
        @else
            <button type="button" class="gr-btn" wire:click="$set('pane', 'home')">Back</button>
        @endif
        <span class="gi-crumb">Inventory <span>›</span> <strong>Inward (GRN)</strong></span>
    </div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif
    @if ($pane === 'home')
        <div class="gi-hero">
            <div class="gi-hero-copy">
                <h1>Inward</h1>
            </div>
            @can('inventory.create')
                <button type="button" class="gi-fab" wire:click="$set('pane', 'form')">
                    <span aria-hidden="true">
                        <svg viewBox="0 0 16 16" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
                    </span>
                    <b>New inward</b>
                </button>
            @else
                <p class="gr-quiet">You can read the inward log. Posting a receipt needs create access.</p>
            @endcan
        </div>
    @elseif ($pane === 'log')
        <div class="gi-log">
            <div class="gi-log-head">
                <h1>Inward log</h1>
            </div>
            <div class="gi-log-filters">
                <label>
                    <span>Invoice</span>
                    <input class="gr-input" wire:model.live.debounce.300ms="logInvoice" placeholder="Invoice number">
                </label>
                <label>
                    <span>Supplier</span>
                    <select class="gr-input" wire:model.live="logSupplier">
                        <option value="">All suppliers</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Material</span>
                    <input class="gr-input" wire:model.live.debounce.300ms="logMaterial" placeholder="Code or name">
                </label>
                <label>
                    <span>From</span>
                    <input class="gr-input" type="date" wire:model.live="logFrom">
                </label>
                <label>
                    <span>To</span>
                    <input class="gr-input" type="date" wire:model.live="logTo">
                </label>
                <button type="button" class="gr-btn" wire:click="clearLog">Clear</button>
            </div>

            @if ($openGrn)
                @php
                    $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.') ?: '0';
                @endphp
                <div class="gi-log-detail">
                    <div class="gi-log-detail-bar">
                        <button type="button" class="gr-btn" wire:click="$set('logOpen', null)">Back to log</button>
                        <div>
                            <b>{{ $openGrn->supplier?->name ?: 'Supplier' }}</b>
                            <span>{{ $openGrn->grn_number }} · {{ $openGrn->supplier_invoice_no ?: 'No invoice' }} · {{ $openGrn->supplier_invoice_date?->format('d M Y') ?: '—' }}</span>
                        </div>
                    </div>
                    <div class="gr-table-wrap">
                        <table class="gr-table">
                            <thead>
                                <tr>
                                    <th>Material</th>
                                    <th>Batch</th>
                                    <th>Packing</th>
                                    <th>Bin</th>
                                    <th class="num">Accepted</th>
                                    <th class="num">Rejected</th>
                                    <th class="num">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($openGrn->lines as $line)
                                    @php
                                        $batch = $openGrn->stockBatches->first(fn ($row) => (int) $row->product_id === (int) $line->product_id && $row->batch_no === $line->batch_no);
                                        $packs = $batch?->packs?->map(fn ($pack) => $qty($pack->count).' × '.$pack->pack_label)->implode(', ');
                                        $unit = $line->product?->unit?->code ?: ($line->product?->uom ?: '');
                                    @endphp
                                    <tr>
                                        <td>
                                            <b>{{ $line->product?->name ?: 'Material' }}</b>
                                            <small>{{ $line->product?->item_code ?: '—' }}</small>
                                        </td>
                                        <td>
                                            <b>{{ $line->batch_no ?: '—' }}</b>
                                            <small>Mfg {{ $line->mfg_date?->format('d M Y') ?: '—' }} · Exp {{ $line->expiry_date?->format('d M Y') ?: '—' }}</small>
                                        </td>
                                        <td>{{ $packs !== '' ? $packs : '—' }}</td>
                                        <td>{{ $line->location ? ($line->location->warehouse?->name.' / '.$line->location->bin_code) : '—' }}</td>
                                        <td class="num">{{ $qty($line->qty_accepted) }} {{ $unit }}</td>
                                        <td class="num">{{ $qty($line->qty_rejected) }} {{ $unit }}</td>
                                        <td class="num">{{ format_inr((float) $line->qty_accepted * (float) $line->rate) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7">No lines on this inward.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="gi-log-grid">
                    @forelse ($grns as $grn)
                        @php
                            $accepted = (float) $grn->lines->sum('qty_accepted');
                            $rejected = (float) $grn->lines->sum('qty_rejected');
                            $names = $grn->lines->map(fn ($line) => $line->product?->item_code)->filter()->unique()->take(3)->implode(', ');
                        @endphp
                        <button type="button" class="gi-log-card" wire:click="$set('logOpen', {{ $grn->id }})">
                            <div>
                                <b>{{ $grn->supplier?->name ?: 'Supplier' }}</b>
                                <span>{{ $grn->supplier_invoice_no ?: 'No invoice' }} · {{ $grn->grn_number }}</span>
                                <small>{{ $names !== '' ? $names : 'No materials' }}</small>
                            </div>
                            <strong>{{ rtrim(rtrim(number_format($accepted, 3, '.', ''), '0'), '.') ?: '0' }}</strong>
                            <em>{{ $grn->supplier_invoice_date?->format('d M Y') ?: '—' }}{{ $rejected > 0 ? ' · '.$rejected.' rejected' : '' }}</em>
                        </button>
                    @empty
                        <p class="gi-log-empty">No inwards match these filters.</p>
                    @endforelse
                </div>
            @endif
        </div>
    @else
        <div class="gi-panel">
            <div class="gi-form-head">
                <h1>New inward</h1>
            </div>

            <div class="gi-block">
                <div class="gi-subhead">
                    <div class="gi-label">Vendor</div>
                </div>
                <div class="gi-grid">
                    <label>
                        <span class="gi-cap">Supplier <em>*</em></span>
                        <select class="gr-input" wire:model.live="header.supplier_id">
                            <option value="">Select supplier</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                        @error('supplier_id') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span class="gi-cap">Invoice number <em>*</em></span>
                        <input class="gr-input" wire:model.live="header.supplier_invoice_no" placeholder="Supplier invoice">
                        @error('supplier_invoice_no') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span class="gi-cap">Invoice date <em>*</em></span>
                        <input class="gr-input" type="date" wire:model.live="header.supplier_invoice_date">
                    </label>
                    <label>
                        <span class="gi-cap">Purchase order <em>*</em></span>
                        <select class="gr-input" wire:model.live="header.purchase_order_id">
                            <option value="">Approved PO</option>
                            @foreach ($purchaseOrders as $purchaseOrder)
                                <option value="{{ $purchaseOrder->id }}">{{ $purchaseOrder->po_number }} — {{ $purchaseOrder->supplier?->name }}</option>
                            @endforeach
                        </select>
                        @error('purchase_order_id') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label class="span-3">
                        <span class="gi-cap">Condition note</span>
                        <input class="gr-input" wire:model="header.condition_note" placeholder="How the goods arrived">
                    </label>
                    <label class="gi-file">
                        <input type="file" wire:model="document">
                        <span class="gi-file-mark" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 18v-6"/><path d="M9 15l3-3 3 3"/></svg>
                        </span>
                        <span class="gi-file-copy">
                            @if ($document)
                                <b>{{ $document->getClientOriginalName() }}</b>
                                <small wire:loading.remove wire:target="document">Attached. It saves when you post.</small>
                            @else
                                <b>Upload document</b>
                                <small>Invoice, MSDS, or delivery note</small>
                            @endif
                            <small wire:loading wire:target="document">Uploading…</small>
                        </span>
                        @error('document') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label class="span-3">
                        <span class="gi-cap">Hazard override</span>
                        <input class="gr-input" wire:model="header.hazard_override_note" placeholder="Only if the product and the bin conflict">
                        @error('hazard_override_note') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label class="gi-msds">
                        <span class="gi-cap">MSDS</span>
                        <button type="button" class="gi-msds-btn {{ ! empty($header['msds_verified']) ? 'on' : '' }}" wire:click="toggleMsds">
                            <i aria-hidden="true">{{ ! empty($header['msds_verified']) ? '✓' : '' }}</i>
                            {{ ! empty($header['msds_verified']) ? 'Verified' : 'Not verified' }}
                        </button>
                    </label>
                </div>
            </div>

            <div class="gi-block">
                <div class="gi-subhead">
                    <div class="gi-label">Items</div>
                    @can('inventory.create')
                        <button type="button" class="gr-btn" wire:click="addLine">Add line</button>
                    @endcan
                </div>
                @error('lines') <div class="gr-error" style="margin:-6px 0 12px">{{ $message }}</div> @enderror
                @foreach ($lines as $i => $line)
                    @php
                        $lineCategory = (string) ($line['category_id'] ?? '');
                        $lineSub = (string) ($line['sub_category_id'] ?? '');
                        $lineSubs = $lineCategory !== ''
                            ? ($categories->firstWhere('id', (int) $lineCategory)?->children ?? collect())
                            : collect();
                        $lineProducts = $products
                            ->when($lineCategory !== '', fn ($rows) => $rows->where('category_id', (int) $lineCategory))
                            ->when($lineSub !== '', fn ($rows) => $rows->where('sub_category_id', (int) $lineSub))
                            ->values();
                    @endphp
                    <div class="gi-item" wire:key="in-line-{{ $i }}">
                        <div class="gi-item-top">
                            <b>Line {{ $i + 1 }}</b>
                            @if (count($lines) > 1)
                                <button type="button" wire:click="removeLine({{ $i }})">Remove</button>
                            @endif
                        </div>
                        <div class="gi-grid">
                            <label>
                                <span class="gi-cap">Category</span>
                                <select class="gr-input" wire:model.live="lines.{{ $i }}.category_id">
                                    <option value="">All categories</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>
                                <span class="gi-cap">Subcategory</span>
                                <select class="gr-input" wire:model.live="lines.{{ $i }}.sub_category_id" @disabled($lineCategory === '')>
                                    <option value="">{{ $lineCategory === '' ? 'Choose a category first' : 'All subcategories' }}</option>
                                    @foreach ($lineSubs as $subcategory)
                                        <option value="{{ $subcategory->id }}">{{ $subcategory->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="span-2">
                                <span class="gi-cap">Material code <em>*</em></span>
                                @php
                                    $term = mb_strtolower(trim((string) ($line['material_query'] ?? '')));
                                    $materialMatches = $lineProducts->filter(function ($product) use ($term) {
                                        if ($term === '') {
                                            return true;
                                        }
                                        return str_contains(mb_strtolower($product->item_code), $term)
                                            || str_contains(mb_strtolower($product->name), $term);
                                    })->take(12);
                                @endphp
                                <div class="gi-combo" x-data="{ open: false }" @click.outside="open = false">
                                    <input class="gr-input" wire:model.live.debounce.200ms="lines.{{ $i }}.material_query" placeholder="Type a code or pick one" autocomplete="off" @focus="open = true" @input="open = true">
                                    <div class="gi-combo-list" x-show="open" x-cloak>
                                        @forelse ($materialMatches as $product)
                                            <button type="button" wire:click="pickMaterial({{ $i }}, {{ $product->id }})" @click="open = false">
                                                <b>{{ $product->item_code }}</b>
                                                <span>{{ $product->name }}</span>
                                            </button>
                                        @empty
                                            <div class="gi-combo-empty">No materials match</div>
                                        @endforelse
                                    </div>
                                </div>
                                @error('lines.'.$i.'.product_id') <small class="gr-error">{{ $message }}</small> @enderror
                                @if (! empty($line['po_open']))
                                    <small class="gr-quiet">Still open on the PO: {{ $line['po_open'] }}</small>
                                @endif
                            </label>
                        </div>
                        @php
                            $chosen = $products->firstWhere('id', (int) ($line['product_id'] ?? 0));
                            $packChoices = $chosen?->packSizes ?? collect();
                            $unit = $chosen?->unit?->code ?: ($chosen?->uom ?: 'kg');
                            $coming = 0;
                        @endphp
                        <div class="gi-packs">
                            <div class="gi-pack-head">Packing</div>
                            @if (! $chosen)
                                <p class="gr-quiet">Choose a material. Packing sizes come from that product.</p>
                            @else
                                @foreach (($line['packs'] ?? []) as $p => $pack)
                                    @php
                                        $isCustom = ($pack['pack_size_id'] ?? '') === 'custom';
                                        $size = $isCustom ? null : $packChoices->firstWhere('id', (int) ($pack['pack_size_id'] ?? 0));
                                        $each = $isCustom ? (float) ($pack['custom_qty'] ?? 0) : (float) ($size?->quantity ?? 0);
                                        $rowUnit = $isCustom ? (trim((string) ($pack['custom_unit'] ?? '')) ?: $unit) : ($size?->unit ?: $unit);
                                        $rowQty = ($each > 0 && (float) ($pack['count'] ?? 0) > 0) ? $each * (float) $pack['count'] : 0;
                                        $coming += $rowQty;
                                    @endphp
                                    <div wire:key="pack-{{ $i }}-{{ $p }}">
                                        <div class="gi-pack">
                                            <label>
                                                <span class="gi-cap">Packing size</span>
                                                <select class="gr-input" wire:model.live="lines.{{ $i }}.packs.{{ $p }}.pack_size_id">
                                                    <option value="">Choose a size</option>
                                                    @foreach ($packChoices as $choice)
                                                        <option value="{{ $choice->id }}">{{ $choice->label }}{{ $choice->quantity ? ' · '.rtrim(rtrim(number_format((float) $choice->quantity, 3, '.', ''), '0'), '.').' '.$choice->unit : '' }}</option>
                                                    @endforeach
                                                    <option value="custom">Custom</option>
                                                </select>
                                            </label>
                                            <label>
                                                <span class="gi-cap">How many</span>
                                                <input class="gr-input" type="number" min="0" step="1" wire:model.live="lines.{{ $i }}.packs.{{ $p }}.count" placeholder="0">
                                            </label>
                                            <label>
                                                <span class="gi-cap">Quantity</span>
                                                <input class="gr-input" value="{{ $rowQty > 0 ? rtrim(rtrim(number_format($rowQty, 3, '.', ''), '0'), '.').' '.$rowUnit : '—' }}" readonly>
                                            </label>
                                            @if (count($line['packs'] ?? []) > 1)
                                                <button type="button" class="gi-pack-x" wire:click="removePackRow({{ $i }}, {{ $p }})" aria-label="Remove packing">×</button>
                                            @else
                                                <span></span>
                                            @endif
                                        </div>
                                        @if ($isCustom)
                                            <div class="gi-pack gi-pack-custom">
                                                <label>
                                                    <span class="gi-cap">Name</span>
                                                    <input class="gr-input" wire:model.live="lines.{{ $i }}.packs.{{ $p }}.custom_label" placeholder="Drum, bin, bag">
                                                </label>
                                                <label>
                                                    <span class="gi-cap">Each</span>
                                                    <input class="gr-input" type="number" min="0" step="0.001" wire:model.live="lines.{{ $i }}.packs.{{ $p }}.custom_qty" placeholder="0">
                                                </label>
                                                <label>
                                                    <span class="gi-cap">Unit</span>
                                                    <input class="gr-input" wire:model.live="lines.{{ $i }}.packs.{{ $p }}.custom_unit" placeholder="kg">
                                                </label>
                                                <span></span>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                                <div class="gi-pack-foot">
                                    <button type="button" class="gr-btn" wire:click="addPackRow({{ $i }})">Add another packing</button>
                                    <span>Coming <b>{{ $coming > 0 ? rtrim(rtrim(number_format($coming, 3, '.', ''), '0'), '.').' '.$unit : '—' }}</b></span>
                                </div>
                            @endif
                        </div>
                        <div class="gi-grid gi-grid-next">
                            <label>
                                <span class="gi-cap">Batch number <em>*</em></span>
                                <input class="gr-input" wire:model.live="lines.{{ $i }}.batch_no" placeholder="Lot on the pack">
                                @error('lines.'.$i.'.batch_no') <small class="gr-error">{{ $message }}</small> @enderror
                            </label>
                            <label>
                                <span class="gi-cap">Manufactured</span>
                                <input class="gr-input" type="date" wire:model="lines.{{ $i }}.mfg_date">
                            </label>
                            <label>
                                <span class="gi-cap">Expiry</span>
                                <input class="gr-input" type="date" wire:model.live="lines.{{ $i }}.expiry_date">
                                @error('lines.'.$i.'.expiry_date') <small class="gr-error">{{ $message }}</small> @enderror
                            </label>
                            <label>
                                <span class="gi-cap">Accepted</span>
                                <input class="gr-input" type="number" step="0.001" min="0" wire:model.live="lines.{{ $i }}.qty_accepted" placeholder="0">
                            </label>
                            <label>
                                <span class="gi-cap">Rejected</span>
                                <input class="gr-input" type="number" step="0.001" min="0" wire:model.live="lines.{{ $i }}.qty_rejected" placeholder="0">
                                @error('lines.'.$i.'.qty_received') <small class="gr-error">{{ $message }}</small> @enderror
                            </label>
                            <label>
                                <span class="gi-cap">Rate <em>*</em></span>
                                <input class="gr-input" type="number" step="0.01" wire:model.live="lines.{{ $i }}.rate" placeholder="0.00">
                                @error('lines.'.$i.'.rate') <small class="gr-error">{{ $message }}</small> @enderror
                            </label>
                            <label class="span-2">
                                <span class="gi-cap">Storage bin <em>*</em></span>
                                <select class="gr-input" wire:model.live="lines.{{ $i }}.location_id">
                                    <option value="">Shelf in the warehouse</option>
                                    @foreach ($locations as $loc)
                                        <option value="{{ $loc->id }}">{{ $loc->warehouse?->name }} / {{ $loc->bin_code }}</option>
                                    @endforeach
                                </select>
                                @error('lines.'.$i.'.location_id') <small class="gr-error">{{ $message }}</small> @enderror
                            </label>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @php
            $filledCount = collect($lines)->filter(fn ($line) => filled($line['product_id'] ?? null) || filled($line['batch_no'] ?? null))->count();
            $missingHint = $this->postHint();
            $postHint = $errors->first() ?: $missingHint;
        @endphp
        @teleport('body')
            <div class="gi-actionbar">
                <span class="gi-action-note">
                    {{ $filledCount }} {{ $filledCount === 1 ? 'line' : 'lines' }}
                    @if ($postHint !== '')
                        <em>{{ $postHint }}</em>
                    @endif
                </span>
                <div>
                    <button type="button" class="gr-btn" wire:click="openPreview">Preview</button>
                    @can('inventory.create')
                        <button type="button" class="gr-btn primary" wire:click="save" wire:loading.attr="disabled" wire:target="save" @disabled($missingHint !== '')>Post inward</button>
                    @endcan
                </div>
            </div>
        @endteleport

        @if ($showPreview)
            @php
                $previewSupplier = $suppliers->firstWhere('id', (int) ($header['supplier_id'] ?? 0));
                $previewLines = collect($lines)->filter(fn ($line) => filled($line['product_id'] ?? null) || filled($line['batch_no'] ?? null))->values();
                $previewValue = $previewLines->sum(fn ($line) => (float) ($line['qty_accepted'] ?? 0) * (float) ($line['rate'] ?? 0));
                $previewAccepted = $previewLines->sum(fn ($line) => (float) ($line['qty_accepted'] ?? 0));
                $previewRejected = $previewLines->sum(fn ($line) => (float) ($line['qty_rejected'] ?? 0));
            @endphp
            <div class="gr-modal-backdrop" wire:click="closePreview">
                <div class="gr-modal gi-preview" wire:click.stop>
                    <div class="gr-modal-head">
                        <div>
                            <div class="gi-doc-kicker">Inward preview</div>
                            <h2 class="gi-doc-title">{{ $header['grn_number'] }}</h2>
                        </div>
                        <button type="button" class="gr-icon-btn" wire:click="closePreview" aria-label="Close"><i data-lucide="x"></i></button>
                    </div>
                    <div class="gr-modal-body">
                        <div class="gi-preview-meta">
                            <div><small>Supplier</small><b>{{ $previewSupplier?->name ?: '—' }}</b></div>
                            <div><small>Invoice</small><b>{{ $header['supplier_invoice_no'] ?: '—' }}</b></div>
                            <div><small>Date</small><b>{{ $header['supplier_invoice_date'] ? \Illuminate\Support\Carbon::parse($header['supplier_invoice_date'])->format('d M Y') : '—' }}</b></div>
                            <div><small>MSDS</small><b>{{ ! empty($header['msds_verified']) ? 'Verified' : 'Not verified' }}</b></div>
                        </div>
                        <div class="gr-table-wrap">
                            <table class="gr-table">
                                <thead>
                                    <tr>
                                        <th>Material</th>
                                        <th>Batch</th>
                                        <th>Packing</th>
                                        <th>Bin</th>
                                        <th class="num">Accepted</th>
                                        <th class="num">Rejected</th>
                                        <th class="num">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($previewLines as $line)
                                        @php
                                            $product = $products->firstWhere('id', (int) ($line['product_id'] ?? 0));
                                            $bin = $locations->firstWhere('id', (int) ($line['location_id'] ?? 0));
                                            $amount = (float) ($line['qty_accepted'] ?? 0) * (float) ($line['rate'] ?? 0);
                                            $unitCode = $product?->unit?->code ?: ($product?->uom ?: 'kg');
                                            $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.') ?: '0';
                                            $packBits = [];
                                            foreach ($line['packs'] ?? [] as $pack) {
                                                $count = (float) ($pack['count'] ?? 0);
                                                if ($count <= 0) {
                                                    continue;
                                                }
                                                if (($pack['pack_size_id'] ?? '') === 'custom') {
                                                    $each = (float) ($pack['custom_qty'] ?? 0);
                                                    if ($each <= 0) {
                                                        continue;
                                                    }
                                                    $name = trim((string) ($pack['custom_label'] ?? '')) ?: $qty($each).' '.(trim((string) ($pack['custom_unit'] ?? '')) ?: $unitCode);
                                                    $packBits[] = $qty($count).' × '.$name;
                                                    continue;
                                                }
                                                $size = $product?->packSizes?->firstWhere('id', (int) ($pack['pack_size_id'] ?? 0));
                                                if ($size) {
                                                    $packBits[] = $qty($count).' × '.$size->label;
                                                }
                                            }
                                        @endphp
                                        <tr>
                                            <td>
                                                <b>{{ $product?->name ?: 'Material' }}</b>
                                                <small>{{ $product?->item_code ?: '—' }}</small>
                                            </td>
                                            <td>
                                                <b>{{ $line['batch_no'] ?: '—' }}</b>
                                                <small>Mfg {{ $line['mfg_date'] ? \Illuminate\Support\Carbon::parse($line['mfg_date'])->format('d M Y') : '—' }} · Exp {{ $line['expiry_date'] ? \Illuminate\Support\Carbon::parse($line['expiry_date'])->format('d M Y') : '—' }}</small>
                                            </td>
                                            <td>{{ $packBits !== [] ? implode(', ', $packBits) : '—' }}</td>
                                            <td>{{ $bin ? ($bin->warehouse?->name.' / '.$bin->bin_code) : '—' }}</td>
                                            <td class="num">{{ $qty($line['qty_accepted'] ?? 0) }} {{ $unitCode }}</td>
                                            <td class="num">{{ $qty($line['qty_rejected'] ?? 0) }} {{ $unitCode }}</td>
                                            <td class="num">{{ format_inr($amount) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7">No items yet.</td></tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="4">Total</td>
                                        <td class="num">{{ rtrim(rtrim(number_format($previewAccepted, 3, '.', ''), '0'), '.') ?: '0' }}</td>
                                        <td class="num">{{ rtrim(rtrim(number_format($previewRejected, 3, '.', ''), '0'), '.') ?: '0' }}</td>
                                        <td class="num">{{ format_inr($previewValue) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <div class="gr-modal-foot">
                        @if ($postHint !== '')
                            <span class="gi-action-note"><em>{{ $postHint }}</em></span>
                        @endif
                        <button type="button" class="gr-btn" wire:click="closePreview">Close</button>
                        @can('inventory.create')
                            <button type="button" class="gr-btn primary" wire:click="save" wire:loading.attr="disabled" wire:target="save" @disabled($missingHint !== '')>Post inward</button>
                        @endcan
                    </div>
                </div>
            </div>
        @endif
    @endif

    @if ($pane === 'home')
        <div class="gi-logbtn">
            <a href="{{ route('inv.inward', ['view' => 'log']) }}">Inward log</a>
        </div>
    @endif
</section>

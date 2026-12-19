<section class="gr-content smp-page">
    <div class="smp-sheet" style="width:min(960px,100%)">
        <div class="smp-toolbar">
            <a href="{{ route('inv.purchase-orders', ['status' => 'pending']) }}" class="gr-btn sm" wire:navigate>Back to purchase orders</a>
        </div>

        <form class="apd-card smp-card" wire:submit="save">
            <div class="smp-hero">
                <span class="c360-code">New purchase order</span>
            </div>

            <div class="apd-grid" style="margin-bottom:18px">
                <label class="apd-field">
                    <span class="apd-label">Supplier</span>
                    <select class="gr-input" wire:model="supplierId">
                        <option value="">Choose a supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                    @error('supplierId') <small class="gr-error">{{ $message }}</small> @enderror
                </label>
                <label class="apd-field">
                    <span class="apd-label">Date</span>
                    <input class="gr-input" type="date" wire:model="poDate">
                    @error('poDate') <small class="gr-error">{{ $message }}</small> @enderror
                </label>
                <label class="apd-field">
                    <span class="apd-label">Expected</span>
                    <input class="gr-input" type="date" wire:model="expectedOn">
                </label>
                <label class="apd-field">
                    <span class="apd-label">Remarks</span>
                    <input class="gr-input" wire:model="remarks" placeholder="Optional">
                </label>
            </div>

            <div style="display:grid;gap:14px">
                @foreach ($lines as $i => $line)
                    @php
                        $product = $products->firstWhere('id', (int) ($line['product_id'] ?? 0));
                        $packs = $product?->packSizes ?? collect();
                        $custom = ($line['pack_size_id'] ?? '') === 'custom';
                        $unit = $product?->unit?->code ?: 'kg';
                    @endphp
                    <div class="apd-card" wire:key="po-line-{{ $i }}" style="background:var(--sunken)">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
                            <strong>Material {{ $i + 1 }}</strong>
                            @if (count($lines) > 1)
                                <button type="button" class="gr-btn sm" wire:click="removeLine({{ $i }})">Remove</button>
                            @endif
                        </div>
                        <div class="apd-grid">
                            <label class="apd-field apd-span-2">
                                <span class="apd-label">Material</span>
                                <select class="gr-input" wire:model.live="lines.{{ $i }}.product_id">
                                    <option value="">Choose a material</option>
                                    @foreach ($products as $choice)
                                        <option value="{{ $choice->id }}">{{ $choice->item_code }} — {{ $choice->name }}</option>
                                    @endforeach
                                </select>
                                @error('lines.'.$i.'.product_id') <small class="gr-error">{{ $message }}</small> @enderror
                            </label>
                            <label class="apd-field">
                                <span class="apd-label">Packing</span>
                                <select class="gr-input" wire:model.live="lines.{{ $i }}.pack_size_id" @disabled(! $product)>
                                    <option value="">{{ $product ? 'Choose a size' : 'Choose a material first' }}</option>
                                    @foreach ($packs as $pack)
                                        <option value="{{ $pack->id }}">{{ $pack->label }}{{ $pack->quantity ? ' · '.rtrim(rtrim(number_format((float) $pack->quantity, 3, '.', ''), '0'), '.').' '.($pack->unit ?: $unit) : '' }}</option>
                                    @endforeach
                                    @if ($product)
                                        <option value="custom">Custom</option>
                                    @endif
                                </select>
                                @error('lines.'.$i.'.pack_size_id') <small class="gr-error">{{ $message }}</small> @enderror
                            </label>
                            <label class="apd-field">
                                <span class="apd-label">How many</span>
                                <input class="gr-input" type="number" min="0" step="1" wire:model.live="lines.{{ $i }}.pack_count" placeholder="0">
                                @error('lines.'.$i.'.pack_count') <small class="gr-error">{{ $message }}</small> @enderror
                            </label>
                            @if ($custom)
                                <label class="apd-field">
                                    <span class="apd-label">Pack name</span>
                                    <input class="gr-input" wire:model="lines.{{ $i }}.custom_label" placeholder="Drum, bag, carboy">
                                </label>
                                <label class="apd-field">
                                    <span class="apd-label">Each ({{ $unit }})</span>
                                    <input class="gr-input" type="number" min="0" step="0.001" wire:model.live="lines.{{ $i }}.custom_qty" placeholder="0">
                                    @error('lines.'.$i.'.custom_qty') <small class="gr-error">{{ $message }}</small> @enderror
                                </label>
                            @endif
                            <label class="apd-field">
                                <span class="apd-label">Quantity</span>
                                <input class="gr-input" value="{{ $line['qty'] !== '' ? $line['qty'].' '.$unit : '—' }}" readonly>
                                @error('lines.'.$i.'.qty') <small class="gr-error">{{ $message }}</small> @enderror
                            </label>
                            <label class="apd-field">
                                <span class="apd-label">Rate</span>
                                <input class="gr-input" type="number" min="0" step="0.01" wire:model="lines.{{ $i }}.rate" placeholder="0.00">
                                @error('lines.'.$i.'.rate') <small class="gr-error">{{ $message }}</small> @enderror
                            </label>
                        </div>
                    </div>
                @endforeach
            </div>
            @error('lines') <small class="gr-error">{{ $message }}</small> @enderror

            <div class="smp-actions" style="margin-top:18px">
                <button type="button" class="gr-btn" wire:click="addLine">Add material</button>
                <button type="submit" class="gr-btn primary smp-approve">Create PO</button>
            </div>
        </form>
    </div>
</section>

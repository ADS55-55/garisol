<section class="gr-content gi-page">
    <div class="gi-detail-top">
        <a class="gr-btn" href="{{ route('inv.stock') }}">Back</a>
        <h1>{{ $product->item_code }}<span>{{ $product->name }}</span></h1>
        <button type="button" class="gr-btn" wire:click="$set('showThreshold', true)">Set threshold</button>
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="gi-tiles">
        <div class="gi-tile">
            <span>On hand</span>
            <b>{{ rtrim(rtrim(number_format($saleable, 3, '.', ''), '0'), '.') }}</b>
            <small>{{ $unit }} saleable</small>
        </div>
        <div class="gi-tile">
            <span>Batches</span>
            <b>{{ $batches->count() }}</b>
            <small>{{ $product->category?->name ?: 'Uncategorised' }}{{ $product->chemicalGroup ? ' · '.$product->chemicalGroup->name : '' }}</small>
        </div>
        <div class="gi-tile {{ $low ? 'warn' : '' }}">
            <span>Reorder level</span>
            <b>{{ rtrim(rtrim(number_format((float) $product->reorder_level, 3, '.', ''), '0'), '.') }}</b>
            <small>{{ $low ? 'Below the threshold' : format_inr($value).' at cost' }}</small>
        </div>
    </div>

    <div class="gi-pack-pills">
        <button type="button" class="{{ $pack === '' ? 'on' : '' }}" wire:click="$set('pack', '')">All</button>
        @foreach ($packGroups as $group)
            <button type="button" class="{{ $pack === $group['label'] ? 'on' : '' }}" wire:click="togglePack({{ \Illuminate\Support\Js::from($group['label']) }})">{{ $group['label'] }}</button>
        @endforeach
    </div>

    <div class="gi-panel" style="margin-bottom:14px">
        <div class="gi-bar gi-lot-filters">
            <b>Batches</b>
            <label>
                <span>Batch</span>
                <input class="gr-input" wire:model.live.debounce.300ms="lot" placeholder="Batch number">
            </label>
        </div>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Batch</th>
                        <th>Inward</th>
                        <th>Made</th>
                        <th>Expiry</th>
                        <th>Bin</th>
                        <th>Packing</th>
                        <th class="num">Available</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($visibleBatches as $row)
                        <tr wire:key="lot-{{ $row->id }}" class="{{ (int) $batch === $row->id ? 'on' : '' }}">
                            <td class="gr-mono">{{ $row->batch_no }}</td>
                            <td>
                                {{ $row->grn?->grn_number ?: '—' }}
                                <div class="gr-quiet">{{ $row->grn?->created_at?->timezone('Asia/Kolkata')->format('d M Y') ?: ($row->created_at?->timezone('Asia/Kolkata')->format('d M Y')) }}</div>
                            </td>
                            <td>{{ $row->mfg_date?->format('d M Y') ?: '—' }}</td>
                            <td>{{ $row->expiry_date?->format('d M Y') ?: '—' }}</td>
                            <td>{{ $row->location?->warehouse?->name }} / {{ $row->location?->bin_code }}</td>
                            @php
                                $held = (float) $row->qty_available;
                                $recorded = (float) $row->packs->sum(fn ($rowPack) => (float) $rowPack->pack_qty * (float) $rowPack->count);
                                $scale = $recorded > 0 ? $held / $recorded : 1;
                                $shownPacks = $pack === ''
                                    ? $row->packs
                                    : $row->packs->filter(fn ($rowPack) => $rowPack->pack_label === $pack);
                                $packText = $shownPacks->isEmpty()
                                    ? '—'
                                    : $shownPacks->map(fn ($rowPack) => rtrim(rtrim(number_format((float) $rowPack->count * $scale, 3, '.', ''), '0'), '.').' × '.$rowPack->pack_label)->implode(', ');
                                $shownQty = $pack === '' || $shownPacks->isEmpty()
                                    ? $held
                                    : (float) $shownPacks->sum(fn ($rowPack) => (float) $rowPack->pack_qty * (float) $rowPack->count * $scale);
                            @endphp
                            <td>{{ $packText }}</td>
                            <td class="num">{{ rtrim(rtrim(number_format($shownQty, 3, '.', ''), '0'), '.') }}</td>
                            <td><span class="gr-pill">Saleable</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="gr-muted">No batches match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="gi-panel">
        <div class="gi-bar">
            <b>Stock movement history</b>
            <div class="gi-pills" style="border:0;padding:0;margin-left:auto">
                <button type="button" class="{{ $move === 'all' ? 'on' : '' }}" wire:click="$set('move', 'all')">All</button>
                <button type="button" class="{{ $move === 'in' ? 'on' : '' }}" wire:click="$set('move', 'in')">Inward</button>
                <button type="button" class="{{ $move === 'out' ? 'on' : '' }}" wire:click="$set('move', 'out')">Out</button>
            </div>
        </div>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>What</th>
                        <th>Batch</th>
                        <th>Reference</th>
                        <th class="num">Qty</th>
                        <th>By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        @php
                            $ref = $movement->refEntity;
                            $refText = $ref?->grn_number ?? $ref?->dispatch_number ?? $ref?->invoice_number ?? $ref?->note_number ?? null;
                            $inbound = $movement->type?->value === 'INWARD';
                        @endphp
                        <tr wire:key="mv-{{ $movement->id }}">
                            <td>{{ $movement->created_at?->timezone('Asia/Kolkata')->format('d M Y, H:i') }}</td>
                            <td>{{ str_replace('_', ' ', $movement->type?->value ?? '') }}</td>
                            <td class="gr-mono">{{ $movement->batch?->batch_no ?: '—' }}</td>
                            <td>{{ $refText ?: ($movement->note ?: '—') }}</td>
                            <td class="num">
                                @php
                                    $qty = (float) $movement->qty;
                                    $sign = $qty < 0 || ! $inbound ? '−' : '+';
                                @endphp
                                {{ $sign }}{{ rtrim(rtrim(number_format(abs($qty), 3, '.', ''), '0'), '.') }}
                            </td>
                            <td>{{ $movement->by?->name ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="gr-muted">No movements for this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showThreshold)
        <div class="gr-modal-backdrop" wire:click="$set('showThreshold', false)">
            <div class="gr-modal" wire:click.stop style="max-width:420px">
                <div class="gr-modal-head">
                    <strong>Set threshold</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showThreshold', false)" aria-label="Close"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body">
                    <p class="gr-quiet">One minimum for all stock of {{ $product->item_code }}. Alerts use this when saleable quantity falls below it.</p>
                    <label class="gr-label" style="margin-top:12px">Reorder level</label>
                    <input class="gr-input" type="number" step="0.001" min="0" wire:model="threshold">
                    @error('threshold') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showThreshold', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="saveThreshold">Save</button>
                </div>
            </div>
        </div>
    @endif
</section>

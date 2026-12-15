<section class="gr-content">
    <div class="inv-filters">
        <label>
            <span>Batch</span>
            <input class="gr-input" placeholder="Search a batch number" wire:model.live.debounce.300ms="query">
        </label>
        <label>
            <span>Warehouse</span>
            <select class="gr-input" wire:model.live="warehouse">
                <option value="">All</option>
                @foreach ($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <div class="gi-tiles inv-kpis">
        <div class="gi-tile"><span>Batches</span><b>{{ $batches->count() }}</b><small>Matching this filter</small></div>
        <div class="gi-tile"><span>Available</span><b>{{ rtrim(rtrim(number_format($availableQty, 3, '.', ''), '0'), '.') ?: '0' }}</b><small>Saleable quantity</small></div>
        <div class="gi-tile"><span>Quarantine</span><b>{{ rtrim(rtrim(number_format($quarantineQty, 3, '.', ''), '0'), '.') ?: '0' }}</b><small>Held quantity</small></div>
        <div class="gi-tile {{ $nearCount ? 'warn' : '' }}"><span>Near expiry</span><b>{{ $nearCount }}</b><small>Within {{ $nearDays }} days</small></div>
    </div>

    <div class="{{ $primary ? 'inv-batch-layout' : '' }}">
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Batch</th>
                        <th>Product</th>
                        <th>Warehouse</th>
                        <th>Bin</th>
                        <th class="num">Available</th>
                        <th>Expiry</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        @php
                            $days = $batch->expiry_date ? (int) now()->startOfDay()->diffInDays($batch->expiry_date->copy()->startOfDay(), false) : null;
                            $unit = $batch->product?->unit?->code ?? 'kg';
                        @endphp
                        <tr wire:key="batch-{{ $batch->id }}" wire:click="$set('selected', {{ $batch->id }})" class="{{ $primary?->id === $batch->id ? 'on' : '' }}" style="cursor:pointer">
                            <td class="gr-mono">{{ $batch->batch_no }}</td>
                            <td>
                                <b>{{ $batch->product?->name }}</b>
                                <div class="gr-quiet">{{ $batch->product?->item_code }}</div>
                            </td>
                            <td>{{ $batch->location?->warehouse?->name ?: '—' }}</td>
                            <td>{{ $batch->location?->bin_code ?: '—' }}</td>
                            <td class="num">{{ rtrim(rtrim(number_format((float) $batch->qty_available, 3, '.', ''), '0'), '.') }} {{ $unit }}</td>
                            <td>
                                @if ($days === null)
                                    —
                                @else
                                    <span class="gr-pill {{ $days < 0 ? 'danger' : ($days <= $nearDays ? 'warn' : '') }}">{{ $days < 0 ? 'Expired' : $batch->expiry_date->format('d M Y') }}</span>
                                @endif
                            </td>
                            <td>{{ str_replace('_', ' ', $batch->status?->value ?? '—') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="gr-muted">No batches match.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($primary)
            @php
                $product = $primary->product;
                $unit = $product?->unit?->code ?? 'kg';
                $onHand = (float) $primary->qty_available + (float) $primary->qty_quarantine;
                $hazard = $product?->hazard_class?->value;
            @endphp
            <div>
                <div class="gr-card">
                    <div class="gr-kpi-label" style="margin-bottom:10px">{{ $primary->batch_no }}</div>
                    <div class="inv-label">
                        <div class="t">{{ $product?->name }}</div>
                        <div class="r"><span>{{ $product?->item_code }}</span><span>{{ $unit }}</span></div>
                        {!! $barcode !!}
                        <div class="r"><b>{{ $primary->batch_no }}</b><span>Exp {{ $primary->expiry_date?->format('d M Y') ?: '—' }}</span></div>
                        <div class="r"><span>{{ $primary->location?->warehouse?->name }} / {{ $primary->location?->bin_code }}</span><span>{{ rtrim(rtrim(number_format($onHand, 3, '.', ''), '0'), '.') }} {{ $unit }}</span></div>
                        @if ($hazard && $hazard !== 'NONE')
                            <span class="hz">{{ ucfirst(strtolower($hazard)) }}</span>
                        @endif
                    </div>
                    <div class="inv-toolbar" style="margin-top:12px">
                        <input class="gr-input" type="number" min="1" max="40" style="max-width:90px" wire:model.live="labelCopies">
                        <button type="button" class="gr-btn primary" onclick="window.print()">Print {{ $copies }}</button>
                    </div>
                    <div class="inv-print">
                        @for ($i = 0; $i < $copies; $i++)
                            <div class="inv-label sheet">
                                <div class="t">{{ $product?->name }}</div>
                                <div class="r"><span>{{ $product?->item_code }}</span><span>{{ $unit }}</span></div>
                                {!! $barcode !!}
                                <div class="r"><b>{{ $primary->batch_no }}</b><span>{{ $primary->expiry_date?->format('d M Y') }}</span></div>
                            </div>
                        @endfor
                    </div>
                </div>
                <div class="gr-card" style="margin-top:12px">
                    <div class="gr-kpi-label" style="margin-bottom:12px">Trace</div>
                    <div class="inv-tl">
                        @forelse ($trace as $movement)
                            <div class="e">
                                <b>{{ str_replace('_', ' ', $movement->type?->value ?? 'Movement') }}</b>
                                <span>{{ $movement->created_at?->timezone('Asia/Kolkata')->format('d M Y H:i') }} · {{ rtrim(rtrim(number_format((float) $movement->qty, 3, '.', ''), '0'), '.') }} {{ $unit }} · {{ $movement->note ?: $movement->by?->name }}</span>
                            </div>
                        @empty
                            <div class="e"><b>No movements yet</b><span>This batch has no ledger rows.</span></div>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>

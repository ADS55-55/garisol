<section class="gr-content">
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="inv-filters">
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
        <div class="gi-tile"><span>Lots</span><b>{{ $lotCount }}</b><small>Held right now</small></div>
        <div class="gi-tile"><span>Quantity</span><b>{{ rtrim(rtrim(number_format($heldQty, 3, '.', ''), '0'), '.') ?: '0' }}</b><small>Across these lots</small></div>
        <div class="gi-tile"><span>Warehouses</span><b>{{ $warehouseCount }}</b><small>Where it is sitting</small></div>
        <div class="gi-tile {{ $expiredCount ? 'warn' : '' }}"><span>Expired</span><b>{{ $expiredCount }}</b><small>Cannot be released</small></div>
    </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Batch</th>
                    <th>Product</th>
                    <th>Warehouse</th>
                    <th>Bin</th>
                    <th class="num">Quantity</th>
                    <th>Why held</th>
                    <th>Source</th>
                    <th>Waiting</th>
                    <th style="text-align:right">Decision</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $batch)
                    @php
                        $qty = (float) $batch->qty_quarantine > 0 ? (float) $batch->qty_quarantine : (float) $batch->qty_available;
                        $unit = $batch->product?->unit?->code ?? 'kg';
                        $why = $batch->status?->value === 'EXPIRED' ? 'Expired' : ($batch->status?->value === 'HOLD' ? 'Hold' : 'Quarantine');
                        $expired = $batch->status?->value === 'EXPIRED' || ($batch->expiry_date && $batch->expiry_date->isPast());
                    @endphp
                    <tr wire:key="q-{{ $batch->id }}">
                        <td class="gr-mono">{{ $batch->batch_no }}</td>
                        <td>
                            <b>{{ $batch->product?->name }}</b>
                            <div class="gr-quiet">{{ $batch->product?->item_code }}</div>
                        </td>
                        <td>{{ $batch->location?->warehouse?->name ?: '—' }}</td>
                        <td>{{ $batch->location?->bin_code ?: '—' }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.') }} {{ $unit }}</td>
                        <td><span class="gr-pill {{ $why === 'Expired' ? 'danger' : ($why === 'Hold' ? 'info' : 'warn') }}">{{ $why }}</span></td>
                        <td class="gr-muted">{{ $batch->grn?->grn_number ?: '—' }}</td>
                        <td>{{ $batch->updated_at?->diffForHumans(short: true) }}</td>
                        <td style="text-align:right;white-space:nowrap">
                            @unless ($expired)
                                <button type="button" class="gr-btn" wire:click="startRelease({{ $batch->id }})">Release</button>
                            @endunless
                            @if ((float) $batch->qty_quarantine > 0 && ! $expired)
                                <button type="button" class="gr-btn" wire:click="startReturn({{ $batch->id }})">Return to supplier</button>
                            @endif
                            <button type="button" class="gr-btn danger" wire:click="startWriteOff({{ $batch->id }})">Write-off</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="gr-muted">Nothing is in quarantine or hold.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($releaseId || $writeOffId || $returnId)
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;max-height:100dvh;overflow:hidden;width:min(480px,100%)">
            <div class="gr-drawer-head">
                <strong style="font-size:18px">
                    {{ $releaseId ? 'Release to saleable' : ($returnId ? 'Return to supplier' : 'Request write-off') }}
                </strong>
                <button type="button" class="gr-icon-btn" wire:click="cancel" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body" style="min-height:0;display:grid;gap:12px;align-content:start">
                @if ($releaseId)
                    <label class="gr-label">Verification note</label>
                    <textarea class="gr-input" rows="4" wire:model="releaseNote" placeholder="What was checked before release"></textarea>
                    @error('releaseNote') <div class="gr-error">{{ $message }}</div> @enderror
                    <button type="button" class="gr-btn primary" wire:click="confirmRelease">Release</button>
                @elseif ($returnId)
                    <label class="gr-label">Note</label>
                    <textarea class="gr-input" rows="4" wire:model="returnNote" placeholder="Why this lot goes back to the supplier"></textarea>
                    @error('returnNote') <div class="gr-error">{{ $message }}</div> @enderror
                    <button type="button" class="gr-btn primary" wire:click="confirmReturn">Post return</button>
                @else
                    <label class="gr-label">Reason</label>
                    <textarea class="gr-input" rows="4" wire:model="writeOffNote" placeholder="Why this quantity should leave stock"></textarea>
                    @error('writeOffNote') <div class="gr-error">{{ $message }}</div> @enderror
                    <button type="button" class="gr-btn danger" wire:click="confirmWriteOff">Send for approval</button>
                @endif
            </div>
        </aside>
    @endif
</section>

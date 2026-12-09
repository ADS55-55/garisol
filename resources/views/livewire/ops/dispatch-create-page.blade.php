<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <div class="gr-row" style="gap:8px;margin-bottom:6px">
                <span class="gr-mono gr-quiet">{{ $order->so_number }}</span>
                <span class="gr-pill">{{ $order->status?->value }}</span>
            </div>
            <h1 class="gr-heading">Create Dispatch</h1>
            <p class="gr-subheading">{{ $order->customer?->name }} · FEFO auto-fill · override needs a reason</p>
        </div>
        <a href="{{ route('ops.dispatch') }}" class="gr-btn">Queue</a>
    </div>

    @error('lines') <div class="gr-flash" style="border-color:rgba(220,90,90,.45)">{{ $message }}</div> @enderror

    <div class="gr-card" style="margin-bottom:16px;display:grid;gap:12px">
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px">
            <div>
                <label class="gr-label">Dispatch date</label>
                <input type="date" class="gr-input" wire:model="dispatch_date">
                @error('dispatch_date') <div class="gr-error">{{ $message }}</div> @enderror
            </div>
            <div>
                <label class="gr-label">Vehicle no</label>
                <input class="gr-input" wire:model="vehicle_no" placeholder="TN 38 …">
            </div>
            <div>
                <label class="gr-label">E-way bill</label>
                <input class="gr-input" wire:model="eway_bill_no">
            </div>
            <div>
                <label class="gr-label">Driver</label>
                <input class="gr-input" wire:model="driver_name">
            </div>
            <div>
                <label class="gr-label">Driver phone</label>
                <input class="gr-input" wire:model="driver_phone">
            </div>
            <div>
                <label class="gr-label">Transporter</label>
                <input class="gr-input" wire:model="transporter">
            </div>
            <div>
                <label class="gr-label">Dispatch time</label>
                <input type="datetime-local" class="gr-input" wire:model="dispatched_at">
            </div>
            <div>
                <label class="gr-label">Delivery priority</label>
                <select class="gr-input" wire:model="delivery_priority">
                    <option value="normal">Normal</option>
                    <option value="high">High</option>
                    <option value="urgent">Urgent</option>
                </select>
            </div>
        </div>
    </div>

    @forelse ($lines as $i => $line)
        <article class="gr-card" style="margin-bottom:14px" wire:key="dline-{{ $line['so_line_id'] }}">
            <div class="gr-between" style="margin-bottom:10px;flex-wrap:wrap">
                <div>
                    <div style="font-weight:600">{{ $line['product_label'] }}</div>
                    <div class="gr-muted" style="font-size:12px">
                        Ordered {{ $line['ordered'] }} {{ $line['uom'] }}
                        · Remaining {{ $line['remaining'] }}
                        · Available {{ $line['available'] }}
                        @if ($line['remaining'] > $line['available'] + 0.0001)
                            · <span class="gr-negative">Backorder {{ round($line['remaining'] - $line['available'], 3) }}</span>
                        @endif
                    </div>
                </div>
                <div style="width:140px">
                    <label class="gr-label">Qty to dispatch</label>
                    <input type="number" step="0.001" min="0" class="gr-input sm" wire:model.live="lines.{{ $i }}.qty"
                           max="{{ min($line['remaining'], $line['available']) }}">
                    @error('lines.'.$i.'.qty') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="gr-kpi-label" style="margin-bottom:8px">Allocation <span class="gr-quiet">(FEFO)</span></div>

            @if (empty($line['allocations']))
                <p class="gr-muted" style="font-size:12px">No available batches — shortfall stays on the SO.</p>
            @else
                <div class="gr-table-wrap">
                    <table class="gr-table">
                        <thead>
                            <tr>
                                <th>Batch</th>
                                <th>Expiry</th>
                                <th>Location</th>
                                <th>Qty</th>
                                <th>Tag</th>
                                <th>Override reason</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($line['allocations'] as $ai => $alloc)
                                <tr wire:key="alloc-{{ $i }}-{{ $ai }}">
                                    <td style="min-width:160px">
                                        <select class="gr-input sm" wire:model.live="lines.{{ $i }}.allocations.{{ $ai }}.batch_id">
                                            @foreach ($batchOptions[$line['so_line_id']] ?? [] as $batch)
                                                <option value="{{ $batch->id }}">{{ $batch->batch_no }} ({{ rtrim(rtrim(number_format((float)$batch->qty_available, 3, '.', ''), '0'), '.') }})</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="gr-mono" style="font-size:11px">{{ $alloc['expiry_date'] ?: '—' }}</td>
                                    <td style="font-size:11px">{{ $alloc['location'] ?: '—' }}</td>
                                    <td>
                                        <input type="number" step="0.001" min="0" class="gr-input sm" style="width:90px" wire:model="lines.{{ $i }}.allocations.{{ $ai }}.qty">
                                    </td>
                                    <td>
                                        @if ($alloc['fefo'] ?? false)
                                            <span class="gr-pill">FEFO</span>
                                        @else
                                            <span class="gr-pill warn">Manual</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if (! ($alloc['fefo'] ?? false))
                                            <input class="gr-input sm" wire:model="lines.{{ $i }}.allocations.{{ $ai }}.override_reason" placeholder="Required">
                                        @else
                                            <span class="gr-quiet">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <button type="button" class="gr-btn" style="height:28px;padding:0 8px" wire:click="removeAllocation({{ $i }}, {{ $ai }})">×</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div style="margin-top:10px">
                <button type="button" class="gr-btn" wire:click="addAllocation({{ $i }})">+ Manual batch</button>
            </div>
        </article>
    @empty
        <div class="gr-card gr-muted">Nothing left to dispatch on this order.</div>
    @endforelse

    <div class="gr-between" style="margin-top:8px">
        <span class="gr-muted" style="font-size:12px">Stock is locked per batch on submit — oversell is impossible.</span>
        <button type="button" class="gr-btn primary" wire:click="save" wire:loading.attr="disabled">Post dispatch</button>
    </div>
</section>

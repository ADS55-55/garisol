<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Batches & Barcodes</h1>
            <p class="gr-subheading">Every inward creates a batch. Trace it from receipt to the customer.</p>
        </div>
    </div>
    <x-inv-links
        :uses="['GRN', 'Products (shelf life, hazard)']"
        :feeds="['OPS Dispatch & challan', 'Customer history', 'RPT Batch traceability']"
    />

    <div class="inv-scan">
        <i data-lucide="barcode"></i>
        <input placeholder="Scan or type a batch number…" wire:model.live.debounce.400ms="query">
        <span class="gr-quiet">Scanner works like a keyboard</span>
    </div>

    @if ($primary)
        @php
            $product = $primary->product;
            $unit = $product?->unit?->code ?? 'kg';
            $received = (float) $batches->sum(fn ($b) => (float) $b->qty_available + (float) $b->qty_quarantine);
            $days = $primary->expiry_date ? (int) now()->startOfDay()->diffInDays($primary->expiry_date->copy()->startOfDay(), false) : null;
            $hazard = $product?->hazard_class?->value;
        @endphp
        <div class="inv-split">
            <div>
                <div class="gr-card">
                    <div class="gr-kpi-label" style="margin-bottom:10px">Label preview</div>
                    <div class="inv-label">
                        <div class="t">{{ $product?->name }}</div>
                        <div class="r"><span>{{ $product?->item_code }}</span><span>{{ $unit }}</span></div>
                        {!! $barcode !!}
                        <div class="r"><b>{{ $primary->batch_no }}</b><span>Exp {{ $primary->expiry_date?->format('d M Y') ?: '—' }}</span></div>
                        <div class="r"><span>Mfg {{ $primary->mfg_date?->format('d M Y') ?: '—' }}</span><span>{{ $primary->packs->map(fn ($pack) => rtrim(rtrim(number_format((float) $pack->count, 3, '.', ''), '0'), '.').'×'.$pack->pack_label)->join(' ') ?: 'Garrisol' }}</span></div>
                        @if ($hazard && $hazard !== 'NONE')
                            <span class="hz">{{ ucfirst(strtolower($hazard)) }}</span>
                        @endif
                    </div>
                    <div class="inv-toolbar" style="margin-top:12px">
                        <input class="gr-input" type="number" min="1" max="40" style="max-width:90px" wire:model.live="labelCopies">
                        <button type="button" class="gr-btn primary" onclick="window.print()">Print {{ $copies }} labels</button>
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
                    <div class="gr-kpi-label" style="margin-bottom:10px">Batch {{ $primary->batch_no }}</div>
                    <div class="inv-meta">
                        <div><small>On hand</small><b>{{ rtrim(rtrim(number_format($received, 3, '.', ''), '0'), '.') }} {{ $unit }}</b></div>
                        <div><small>Locations</small><b>{{ $batches->map(fn ($b) => $b->location?->bin_code)->filter()->unique()->implode(', ') ?: '—' }}</b></div>
                        <div><small>Expiry</small><b>@if ($days !== null)<span class="gr-pill {{ $days < 0 ? 'danger' : ($days <= $nearDays ? 'warn' : '') }}">{{ $days < 0 ? 'Expired' : $days.' days' }}</span>@else — @endif</b></div>
                        <div><small>Cost</small><b>{{ format_inr($primary->unit_cost) }}</b></div>
                    </div>
                </div>
            </div>
            <div class="gr-card">
                <div class="gr-kpi-label" style="margin-bottom:12px">Trace</div>
                <div class="inv-tl">
                    @forelse ($trace as $movement)
                        <div class="e">
                            <b>{{ str_replace('_', ' ', $movement->type?->value ?? 'Movement') }}
                                @if ($movement->refEntity?->grn_number) · {{ $movement->refEntity->grn_number }} @endif
                                @if ($movement->refEntity?->dispatch_number) · {{ $movement->refEntity->dispatch_number }} @endif
                            </b>
                            <span>{{ $movement->created_at?->timezone('Asia/Kolkata')->format('d M Y H:i') }} · {{ rtrim(rtrim(number_format((float) $movement->qty, 3, '.', ''), '0'), '.') }} {{ $unit }} · {{ $movement->batch?->location?->bin_code }} · {{ $movement->note ?: 'by '.$movement->by?->name }}</span>
                        </div>
                    @empty
                        <div class="e"><b>No ledger rows yet</b><span>The batch is on file. Movements appear here as stock is received, moved, or issued.</span></div>
                    @endforelse
                    <div class="e">
                        <b>Now</b>
                        <span>{{ rtrim(rtrim(number_format($received, 3, '.', ''), '0'), '.') }} {{ $unit }} across {{ $batches->count() }} location{{ $batches->count() === 1 ? '' : 's' }}.</span>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="gr-card gr-muted">Scan a batch number to open its label, stock, and trace.</div>
    @endif
</section>

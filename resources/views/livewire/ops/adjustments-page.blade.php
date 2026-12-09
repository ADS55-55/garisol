<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Adjustments</h1>
            <p class="gr-subheading">Physical counts, variances, and write-offs. Nothing changes stock without a reason.</p>
        </div>
    </div>
    <x-inv-links
        :uses="['Current stock', 'CTRL Settings (variance %)']"
        :feeds="['CMD Approvals', 'Audit log', 'RPT Variance report']"
    />
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="inv-seg" style="margin-bottom:14px">
        <button type="button" class="{{ $panel === 'count' ? 'on' : '' }}" wire:click="$set('panel', 'count')">Stock count</button>
        <button type="button" class="{{ $panel === 'register' ? 'on' : '' }}" wire:click="$set('panel', 'register')">Variance register</button>
        <button type="button" class="{{ $panel === 'writeoff' ? 'on' : '' }}" wire:click="$set('panel', 'writeoff')">Write-offs</button>
    </div>

    @if ($panel === 'count')
        <div class="inv-split">
            <div>
                <x-data-table-toolbar :search="$search" :per-page="$perPage" />
                <div class="gr-table-wrap">
                    <table class="gr-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Batch</th>
                                <th class="num">System qty</th>
                                <th>Location</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($batches as $batch)
                                <tr wire:key="cnt-{{ $batch->id }}">
                                    <td><b>{{ $batch->product?->name }}</b><div class="gr-mono">{{ $batch->product?->item_code }}</div></td>
                                    <td class="gr-mono">{{ $batch->batch_no }}</td>
                                    <td class="num">{{ $batch->qty_available }}</td>
                                    <td class="gr-muted">{{ $batch->location?->warehouse?->name }} / {{ $batch->location?->bin_code }}</td>
                                    <td><button type="button" class="gr-btn" wire:click="selectBatch({{ $batch->id }})">Count</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <x-data-table-pagination :paginator="$batches" />
            </div>
            <div class="gr-card">
                @if ($selected)
                    <div class="gr-kpi-label">Count · {{ $selected->batch_no }}</div>
                    <p class="gr-muted" style="margin:8px 0 12px">System {{ $selected->qty_available }} {{ $selected->product?->unit?->code ?? '' }}</p>
                    <label class="gr-label">Physical qty</label>
                    <input class="gr-input" type="number" step="0.001" wire:model="countedQty">
                    @error('counted_qty') <div class="gr-error">{{ $message }}</div> @enderror
                    <label class="gr-label" style="margin-top:10px">Reason (required when the count differs)</label>
                    <textarea class="gr-input" rows="3" wire:model="note"></textarea>
                    @error('note') <div class="gr-error">{{ $message }}</div> @enderror
                    <button type="button" class="gr-btn primary" style="margin-top:12px" wire:click="save">Submit count</button>
                    <p class="gr-quiet" style="margin-top:12px">A variance above the limit in Control → Settings goes to STOCK_ADJUSTMENT approval. Stock stays unchanged until that approval is final. Smaller variances post immediately and stay on the register.</p>
                @else
                    <p class="gr-muted">Select a batch and enter the physical quantity.</p>
                @endif
            </div>
        </div>
    @endif

    @if ($panel === 'register')
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product · batch</th>
                        <th class="num">Variance</th>
                        <th>Explanation</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($variances as $row)
                        <tr>
                            <td>{{ $row->created_at?->timezone('Asia/Kolkata')->format('d M Y') }}</td>
                            <td><b>{{ $row->product?->name }}</b><div class="gr-mono">{{ $row->batch?->batch_no }}</div></td>
                            <td class="num">{{ $row->variance_qty }} @if ($row->variance_pct !== null)<span class="gr-quiet">({{ $row->variance_pct }}%)</span>@endif</td>
                            <td class="gr-muted">{{ $row->note ?: '—' }}</td>
                            <td><span class="gr-pill {{ $row->status === 'PENDING_APPROVAL' ? 'warn' : '' }}">{{ str_replace('_', ' ', $row->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="gr-muted">No variances yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($panel === 'writeoff')
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Ref</th>
                        <th>Product</th>
                        <th class="num">Qty</th>
                        <th>Reason</th>
                        <th>Approval</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($writeOffs as $row)
                        <tr>
                            <td class="gr-mono">#{{ $row->id }}</td>
                            <td>{{ $row->context_snapshot['product'] ?? '—' }}</td>
                            <td class="num">{{ $row->payload['qty'] ?? '—' }}</td>
                            <td class="gr-muted">{{ $row->payload['note'] ?? '—' }}</td>
                            <td><span class="gr-pill {{ $row->status?->value === 'PENDING' ? 'warn' : '' }}">{{ $row->status?->value }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="gr-muted">No write-off requests. Start one from Quarantine & Hold.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="gr-quiet" style="margin-top:12px">Write-off flow: request from quarantine, STOCK_WRITEOFF approval, then the stock leaves. Attach the disposal certificate on the approval before it is treated as closed.</p>
    @endif
</section>

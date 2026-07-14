<section class="gr-content">
    <h1 class="gr-heading">Stock Adjustments</h1>
    <p class="gr-subheading">Physical count vs system qty. Variance &gt;5% or &gt;₹10,000 goes to approval before posting.</p>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="gr-grid-2-1">
        <div>
            <x-data-table-toolbar :search="$search" :per-page="$perPage" />
            <div class="gr-table-wrap">
                <table class="gr-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Batch</th>
                            <th>System qty</th>
                            <th>Location</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($batches as $batch)
                            <tr>
                                <td>{{ $batch->product?->item_code }} · {{ $batch->product?->name }}</td>
                                <td class="gr-mono">{{ $batch->batch_no }}</td>
                                <td class="gr-mono">{{ $batch->qty_available }}</td>
                                <td class="gr-muted">{{ $batch->location?->warehouse?->name }}/{{ $batch->location?->bin_code }}</td>
                                <td><button type="button" class="gr-btn" wire:click="selectBatch({{ $batch->id }})">Count</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-data-table-pagination :paginator="$batches" />
        </div>

        <div>
            @if ($selected)
                <div class="gr-card" style="display:grid;gap:12px">
                    <div class="gr-kpi-label">Count · {{ $selected->batch_no }}</div>
                    <div class="gr-muted" style="font-size:12px">System: {{ $selected->qty_available }} {{ $selected->product?->uom }}</div>
                    <div>
                        <label class="gr-label">Counted qty</label>
                        <input class="gr-input" type="number" step="0.001" wire:model="countedQty">
                        @error('counted_qty') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">Note (mandatory)</label>
                        <textarea class="gr-input" wire:model="note"></textarea>
                        @error('note') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <button type="button" class="gr-btn primary" wire:click="save">Post variance</button>
                </div>
            @else
                <div class="gr-card gr-muted">Select a batch to enter a physical count.</div>
            @endif

            <div class="gr-section-title" style="margin-top:18px">Variance register</div>
            <div class="gr-table-wrap">
                <table class="gr-table">
                    <thead>
                        <tr>
                            <th>Batch</th>
                            <th>Δ</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($variances as $row)
                            <tr>
                                <td>
                                    <div class="gr-mono">{{ $row->batch?->batch_no }}</div>
                                    <div class="gr-quiet" style="font-size:10px">{{ $row->product?->item_code }}</div>
                                </td>
                                <td class="gr-mono {{ $row->variance_qty < 0 ? 'gr-negative' : 'gr-positive' }}">{{ $row->variance_qty }}</td>
                                <td><span class="gr-pill {{ $row->status === 'PENDING_APPROVAL' ? 'warn' : '' }}">{{ $row->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="gr-muted">No variances yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

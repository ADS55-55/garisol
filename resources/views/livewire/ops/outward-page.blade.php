<section class="gr-content">
    <h1 class="gr-heading">Outward / Issue</h1>
    <p class="gr-subheading">Dispatch movements (auto) and manual sample / internal issues.</p>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="gr-card" style="margin-bottom:16px">
        <div class="gr-kpi-label">Samples this month</div>
        <div class="gr-kpi-value" style="font-size:24px">{{ $sampleCount }} · {{ format_inr($sampleValue) }}</div>
        <div class="gr-quiet" style="font-size:12px;margin-top:4px">{{ number_format($sampleQty, 3) }} units issued as samples</div>
    </div>

    <div class="gr-tabs">
        <button type="button" class="gr-tab {{ $tab === 'auto' ? 'active' : '' }}" wire:click="setTab('auto')">Auto (Dispatch)</button>
        <button type="button" class="gr-tab {{ $tab === 'manual' ? 'active' : '' }}" wire:click="setTab('manual')">Manual</button>
    </div>

    @if ($tab === 'auto')
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Product</th>
                        <th>Batch</th>
                        <th>Qty</th>
                        <th>By</th>
                        <th>Note</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($auto as $row)
                        <tr>
                            <td class="gr-muted">{{ $row->created_at?->timezone('Asia/Kolkata')->format('d M Y H:i') }}</td>
                            <td>{{ $row->product?->item_code }}</td>
                            <td class="gr-mono">{{ $row->batch?->batch_no }}</td>
                            <td class="gr-mono">{{ $row->qty }}</td>
                            <td>{{ $row->by?->name }}</td>
                            <td class="gr-muted">{{ $row->note }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="gr-muted">No dispatch movements yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($auto instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <x-data-table-pagination :paginator="$auto" />
        @endif
    @else
        @can('inventory.create')
            <div class="gr-card" style="margin-bottom:16px;display:grid;gap:12px;max-width:720px">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div>
                        <label class="gr-label">Type</label>
                        <select class="gr-input" wire:model="form.type">
                            <option value="SAMPLE_ISSUE">SAMPLE_ISSUE</option>
                            <option value="INTERNAL_ISSUE">INTERNAL_ISSUE</option>
                        </select>
                    </div>
                    <div>
                        <label class="gr-label">Product</label>
                        <select class="gr-input" wire:model.live="form.product_id">
                            <option value="">Select…</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}">{{ $product->item_code }} — {{ $product->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="gr-label">Batch (FEFO)</label>
                        <select class="gr-input" wire:model="form.batch_id">
                            <option value="">Select…</option>
                            @foreach ($batches as $batch)
                                <option value="{{ $batch->id }}">
                                    {{ $batch->batch_no }} · {{ $batch->qty_available }} avail · exp {{ $batch->expiry_date?->format('d M Y') ?? '—' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="gr-label">Qty</label>
                        <input class="gr-input" type="number" step="0.001" wire:model="form.qty">
                    </div>
                    <div>
                        <label class="gr-label">Customer (samples)</label>
                        <select class="gr-input" wire:model="form.customer_id">
                            <option value="">—</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="gr-label">Reason</label>
                        <input class="gr-input" wire:model="form.reason">
                        @error('reason') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                </div>
                <button type="button" class="gr-btn primary" wire:click="save">Post issue</button>
            </div>
        @endcan

        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Type</th>
                        <th>Product</th>
                        <th>Batch</th>
                        <th>Qty</th>
                        <th>Reason</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($manual as $row)
                        <tr>
                            <td class="gr-muted">{{ $row->created_at?->timezone('Asia/Kolkata')->format('d M Y H:i') }}</td>
                            <td><span class="gr-pill info">{{ $row->type?->value }}</span></td>
                            <td>{{ $row->product?->item_code }}</td>
                            <td class="gr-mono">{{ $row->batch?->batch_no }}</td>
                            <td class="gr-mono">{{ $row->qty }}</td>
                            <td>{{ $row->note }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="gr-muted">No manual issues yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($manual instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <x-data-table-pagination :paginator="$manual" />
        @endif
    @endif
</section>

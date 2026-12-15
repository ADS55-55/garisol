<section class="gr-content">
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="inv-filters">
        <label>
            <span>Search</span>
            <input class="gr-input" placeholder="Sample, buyer, material" wire:model.live.debounce.300ms="search">
        </label>
        @can('inventory.create')
            <button type="button" class="gr-btn primary" wire:click="openIssue">Issue sample</button>
        @endcan
    </div>

    <div class="gi-tiles inv-kpis">
        <div class="gi-tile"><span>Open</span><b>{{ $openCount }}</b><small>Not closed yet</small></div>
        <div class="gi-tile"><span>Issued</span><b>{{ rtrim(rtrim(number_format($issuedQty, 3, '.', ''), '0'), '.') ?: '0' }}</b><small>Taken from inventory</small></div>
        <div class="gi-tile"><span>Converted</span><b>{{ $convertedCount }}</b><small>Became an order</small></div>
        <div class="gi-tile"><span>Not converted</span><b>{{ $notConvertedCount }}</b><small>Closed without an order</small></div>
    </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Sample</th>
                    <th>Buyer</th>
                    <th>Material</th>
                    <th>Batch</th>
                    <th>Warehouse</th>
                    <th class="num">Qty</th>
                    <th>Remarks</th>
                    <th>Order</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($samples as $sample)
                    <tr wire:key="smp-{{ $sample->id }}">
                        <td class="gr-mono">{{ $sample->sample_no }}</td>
                        <td>{{ $sample->customer_name ?: '—' }}</td>
                        <td>
                            <b>{{ $sample->product_name }}</b>
                            <div class="gr-quiet">{{ $sample->product?->item_code }}</div>
                        </td>
                        <td class="gr-mono">{{ $sample->batch?->batch_no ?: '—' }}</td>
                        <td>{{ $sample->batch?->location?->warehouse?->name ?: '—' }}{{ $sample->batch?->location?->bin_code ? ' / '.$sample->batch->location->bin_code : '' }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) $sample->qty, 3, '.', ''), '0'), '.') }} {{ $sample->unit }}</td>
                        <td>{{ $sample->remarks ?: '—' }}</td>
                        <td>
                            @if ($sample->status === 'done')
                                <span class="gr-pill {{ $sample->converted_to_order ? '' : 'warn' }}">{{ $sample->converted_to_order ? 'Converted' : 'Not converted' }}</span>
                            @else
                                <span class="gr-pill info">Open</span>
                            @endif
                        </td>
                        <td style="text-align:right">
                            @if ($sample->status !== 'done')
                                @can('inventory.edit')
                                    <button type="button" class="gr-btn" wire:click="startClose({{ $sample->id }})">Close</button>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="gr-muted">No samples yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($showIssue)
        <div class="gr-modal-backdrop" wire:click="$set('showIssue', false)">
            <div class="gr-modal" wire:click.stop>
                <div class="gr-modal-head">
                    <strong>Issue sample</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showIssue', false)" aria-label="Close"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    <label>
                        <span class="gr-label">Buyer</span>
                        <select class="gr-input" wire:model.live="issueCustomerId">
                            <option value="">Choose a buyer</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                            @endforeach
                        </select>
                        @error('issueCustomerId') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span class="gr-label">Material</span>
                        <select class="gr-input" wire:model.live="issueProductId">
                            <option value="">Choose a material</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}">{{ $product->item_code }} — {{ $product->name }}</option>
                            @endforeach
                        </select>
                        @error('issueProductId') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span class="gr-label">Batch</span>
                        <select class="gr-input" wire:model.live="issueBatchId">
                            <option value="">{{ $issueProductId ? 'Choose a batch' : 'Choose a material first' }}</option>
                            @foreach ($issueBatches as $batch)
                                <option value="{{ $batch->id }}">{{ $batch->batch_no }} · {{ $batch->location?->warehouse?->name }} / {{ $batch->location?->bin_code }} · {{ rtrim(rtrim(number_format((float) $batch->qty_available, 3, '.', ''), '0'), '.') }} available</option>
                            @endforeach
                        </select>
                        @error('issueBatchId') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span class="gr-label">Quantity</span>
                        <input class="gr-input" type="number" min="0" step="0.001" wire:model.live="issueQty" placeholder="0">
                        @error('issueQty') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span class="gr-label">Note</span>
                        <input class="gr-input" wire:model="issueNote" placeholder="Optional">
                    </label>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showIssue', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="issueSample">Issue</button>
                </div>
            </div>
        </div>
    @endif

    @if ($closing)
        <div class="gr-modal-backdrop" wire:click="$set('closeId', null)">
            <div class="gr-modal" wire:click.stop>
                <div class="gr-modal-head">
                    <div>
                        <strong>{{ $closing->sample_no }}</strong>
                        <div class="gr-quiet">{{ $closing->customer_name }} · {{ $closing->product_name }}</div>
                    </div>
                    <button type="button" class="gr-icon-btn" wire:click="$set('closeId', null)" aria-label="Close"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    <label>
                        <span class="gr-label">Remarks</span>
                        <textarea class="gr-input" rows="4" wire:model="closeRemarks" placeholder="What happened with this sample"></textarea>
                        @error('closeRemarks') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span class="gr-label">Converted to an order</span>
                        <select class="gr-input" wire:model.live="closeConverted">
                            <option value="">Choose</option>
                            <option value="yes">Yes</option>
                            <option value="no">No</option>
                        </select>
                        @error('closeConverted') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('closeId', null)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="completeSample">Complete</button>
                </div>
            </div>
        </div>
    @endif
</section>

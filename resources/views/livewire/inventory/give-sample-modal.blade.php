<div>
    @if ($open)
        <div class="gr-modal-backdrop" wire:click.self="$set('open', false)">
            <div class="gr-modal" wire:click.stop>
                <div class="gr-modal-head">
                    <div>
                        <strong>Give sample</strong>
                        <div class="gr-quiet">Goes for approval first. Stock leaves only after it is approved.</div>
                    </div>
                    <button type="button" class="gr-icon-btn" wire:click="$set('open', false)" aria-label="Close"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    @if ($lockedCustomer)
                        <div class="c360-chip"><span>Existing customer</span><strong>{{ $lockedCustomer->name }}</strong></div>
                    @elseif ($lockedLead)
                        <div class="c360-chip"><span>New lead</span><strong>{{ $lockedLead->company_name }}</strong></div>
                        @if ($lockedLead->hasReceivedSample())
                            <div class="gr-flash" style="margin:0">Sample already given. They've already received it — this request is another sample, not the first one.</div>
                        @endif
                    @else
                        <label>
                            <span class="gr-label">Existing customer</span>
                            <select class="gr-input" wire:model.live="customerId">
                                <option value="">—</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span class="gr-label">Or a new lead</span>
                            <select class="gr-input" wire:model.live="leadId">
                                <option value="">—</option>
                                @foreach ($leads as $lead)
                                    <option value="{{ $lead->id }}">{{ $lead->company_name }}</option>
                                @endforeach
                            </select>
                        </label>
                        @error('customerId') <small class="gr-error">{{ $message }}</small> @enderror
                        @error('leadId') <small class="gr-error">{{ $message }}</small> @enderror
                    @endif
                    <label>
                        <span class="gr-label">Material</span>
                        <select class="gr-input" wire:model.live="productId">
                            <option value="">Choose from inventory</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}">{{ $product->item_code }} — {{ $product->name }}</option>
                            @endforeach
                        </select>
                        @error('productId') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span class="gr-label">Batch</span>
                        <select class="gr-input" wire:model.live="batchId">
                            <option value="">{{ $productId ? 'Choose a batch' : 'Choose a material first' }}</option>
                            @foreach ($batches as $batch)
                                <option value="{{ $batch->id }}">{{ $batch->batch_no }} · {{ $batch->location?->warehouse?->name }} / {{ $batch->location?->bin_code }} · {{ rtrim(rtrim(number_format((float) $batch->qty_available, 3, '.', ''), '0'), '.') }} available</option>
                            @endforeach
                        </select>
                        @error('batchId') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span class="gr-label">Quantity</span>
                        <input class="gr-input" type="number" min="0" step="0.001" wire:model="qty" placeholder="0">
                        @error('qty') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span class="gr-label">Feedback to collect</span>
                        <textarea class="gr-input" rows="3" wire:model="feedbackNeeded" placeholder="What should they tell us after trying this sample?"></textarea>
                        @error('feedbackNeeded') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span class="gr-label">Note</span>
                        <input class="gr-input" wire:model="note" placeholder="Optional">
                    </label>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('open', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="submit">Send for approval</button>
                </div>
            </div>
        </div>
    @endif
</div>

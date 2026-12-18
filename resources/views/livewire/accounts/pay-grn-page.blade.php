<section class="gr-content">
    <div class="rcv-record">
        <form wire:submit="save" class="gr-card rcv-record-card">
            <div>
                <label class="gr-label">Supplier</label>
                <select class="gr-input" wire:model.live="supplierId">
                    <option value="">Select supplier…</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                    @endforeach
                </select>
                @error('supplierId') <div class="gr-error">{{ $message }}</div> @enderror
            </div>

            @if ($supplierId)
                <div>
                    <span class="gr-label">Open GRNs</span>
                    @forelse ($grns as $grn)
                        <label class="acct-pick rcv-tick">
                            <input type="checkbox" value="{{ $grn['id'] }}" wire:model.live="grnIds">
                            <span>
                                <strong>{{ $grn['number'] }}</strong>
                                <small>{{ $grn['invoice'] ?: 'No supplier invoice' }}{{ $grn['date'] ? ' · '.$grn['date'] : '' }}</small>
                            </span>
                            <b>{{ format_inr($grn['open']) }}</b>
                        </label>
                    @empty
                        <div class="rcv-none">No GRN is pending for this supplier.</div>
                    @endforelse
                    @error('grnIds') <div class="gr-error">{{ $message }}</div> @enderror
                    @if ($selectedCount > 1)
                        <p class="gr-quiet">Clubbed · {{ $selectedCount }} GRNs.</p>
                    @endif
                </div>

                @if ($selectedCount > 0)
                    <div>
                        <span class="gr-label">Paid on each GRN</span>
                        @foreach ($selected as $grn)
                            <label class="acct-pick rcv-line-amt">
                                <span>
                                    <strong>{{ $grn['number'] }}</strong>
                                    <small>Open {{ format_inr($grn['open']) }}</small>
                                </span>
                                <input class="gr-input" inputmode="decimal" wire:model.live.debounce.300ms="received.{{ $grn['id'] }}" placeholder="Paid">
                            </label>
                            @error('received.'.$grn['id']) <div class="gr-error">{{ $message }}</div> @enderror
                        @endforeach
                    </div>
                    <div class="portal-onboard-duo">
                        <div>
                            <label class="gr-label">Total amount (₹)</label>
                            <input class="gr-input" wire:model="amount" readonly>
                        </div>
                        <div>
                            <label class="gr-label">Method of transaction</label>
                            <select class="gr-input" wire:model.live="mode">
                                @foreach ($modes as $modeOption)
                                    <option value="{{ $modeOption->value }}">{{ $modeOption->value }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="portal-onboard-duo">
                        <div>
                            <label class="gr-label">Date</label>
                            <input class="gr-input" type="date" wire:model="paidOn">
                        </div>
                        <div>
                            <label class="gr-label">Bank transaction ID</label>
                            <input class="gr-input" wire:model="reference" placeholder="UTR, cheque no.">
                        </div>
                    </div>
                @endif
            @endif

            <div style="display:flex;gap:8px;justify-content:flex-end">
                <a class="gr-btn" href="{{ route('accounts.payables') }}">Back</a>
                <button type="submit" class="gr-btn primary">Record payment</button>
            </div>
        </form>
    </div>
</section>

<section class="gr-content">
    <div class="rcv-record">
        <form wire:submit="save" class="gr-card rcv-record-card">
            <div>
                <label class="gr-label">Expense</label>
                <select class="gr-input" wire:model="expenseHeadId">
                    <option value="">Select…</option>
                    @foreach ($heads as $head)
                        <option value="{{ $head->id }}">{{ $head->name }}</option>
                    @endforeach
                </select>
                @error('expenseHeadId') <div class="gr-error">{{ $message }}</div> @enderror
                @if ($heads->isEmpty())
                    <p class="gr-quiet">Add heads in Control → Masters → Sundry expenses.</p>
                @endif
            </div>
            <div class="portal-onboard-duo">
                <div>
                    <label class="gr-label">Amount (₹)</label>
                    <input class="gr-input" inputmode="decimal" wire:model="amount">
                    @error('amount') <div class="gr-error">{{ $message }}</div> @enderror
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
                    @error('paidOn') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="gr-label">Bank transaction ID</label>
                    <input class="gr-input" wire:model="reference" placeholder="UTR, cheque no.">
                </div>
            </div>
            <div style="display:flex;gap:8px;justify-content:flex-end">
                <a class="gr-btn" href="{{ route('accounts.payables') }}">Back</a>
                <button type="submit" class="gr-btn primary">Record payment</button>
            </div>
        </form>
    </div>
</section>

<section class="gr-content">
    <div class="rcv-record">
        <form wire:submit="save" class="gr-card rcv-record-card">
            <div>
                <label class="gr-label">Customer</label>
                <select class="gr-input" wire:model.live="customerId">
                    <option value="">Select customer…</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                    @endforeach
                </select>
                @error('customerId') <div class="gr-error">{{ $message }}</div> @enderror
            </div>

            @if ($customerId)
                <div>
                    <span class="gr-label">Against invoice</span>
                    @forelse ($invoices as $invoice)
                        <label class="acct-pick rcv-tick">
                            <input type="radio" value="{{ $invoice->id }}" wire:model.live="invoiceId">
                            <span>
                                <strong>{{ $invoice->invoice_number }}</strong>
                                <small>{{ $invoice->invoice_date?->format('d M Y') }} · open {{ format_inr($invoice->balance) }}</small>
                            </span>
                            <b>{{ format_inr($invoice->grand_total) }}</b>
                        </label>
                    @empty
                        <div class="rcv-none">No invoice is open for this customer.</div>
                    @endforelse
                    @error('invoiceId') <div class="gr-error">{{ $message }}</div> @enderror
                </div>

                @if ($invoiceId)
                    <div class="portal-onboard-duo">
                        <div>
                            <label class="gr-label">Amount (₹)</label>
                            <input class="gr-input" inputmode="decimal" wire:model="amount">
                            @error('amount') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Reason</label>
                            <input class="gr-input" wire:model="reason" placeholder="Short supply, rate difference, damage">
                            @error('reason') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    @if ($isDebit)
                        <div>
                            <label class="gr-label">File</label>
                            <input type="file" class="gr-input" wire:model="evidence" multiple accept=".pdf,.jpg,.jpeg,.png,.webp">
                            @error('evidence') <div class="gr-error">{{ $message }}</div> @enderror
                            @error('evidence.*') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                    @endif
                @endif
            @endif

            <div style="display:flex;gap:8px;justify-content:flex-end">
                <a class="gr-btn" href="{{ route('accounts.notes', ['type' => $type]) }}">Back</a>
                <button type="submit" class="gr-btn primary">Send for approval</button>
            </div>
        </form>
    </div>
</section>

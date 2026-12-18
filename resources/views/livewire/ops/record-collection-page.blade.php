<section class="gr-content">
    <div class="rcv-record">
        <form wire:submit="save" class="gr-card rcv-record-card">
            <div>
                <label class="gr-label">Customer</label>
                <select class="gr-input" wire:model.live="customerId">
                    <option value="">Select customer…</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}">{{ $customer->name }} · {{ $customer->customer_code }}</option>
                    @endforeach
                </select>
                @error('customerId') <div class="gr-error">{{ $message }}</div> @enderror
            </div>

            @if ($customerId)
                <div>
                    <span class="gr-label">Open invoices</span>
                    @forelse ($openInvoices as $invoice)
                        <div class="acct-pick rcv-tick">
                            <label>
                                <input type="checkbox" value="{{ $invoice->id }}" wire:model.live="invoiceIds">
                                <span>
                                    <strong>{{ $invoice->invoice_number }}</strong>
                                    <small>{{ $invoice->invoice_date?->format('d M Y') }}</small>
                                </span>
                                <b>{{ format_inr($invoice->balance) }}</b>
                            </label>
                            @can('invoices.view')
                                <a class="gr-btn sm" href="{{ route('ops.invoices.show', $invoice) }}">View</a>
                            @endcan
                        </div>
                    @empty
                        <div class="rcv-none">No invoice is pending for this customer.</div>
                    @endforelse
                    @error('invoiceIds') <div class="gr-error">{{ $message }}</div> @enderror
                    @if ($selectedCount > 1)
                        <p class="gr-quiet">Clubbed · {{ $selectedCount }} invoices · open {{ format_inr($selectedOpen) }}.</p>
                    @elseif ($selectedCount === 1)
                        <p class="gr-quiet">One invoice · open {{ format_inr($selectedOpen) }}. The amount can be less if this is a part payment.</p>
                    @endif
                </div>

                @if ($selectedCount > 0)
                    <div>
                        <span class="gr-label">Received on each invoice</span>
                        @foreach ($selectedInvoices as $invoice)
                            <label class="acct-pick rcv-line-amt">
                                <span>
                                    <strong>{{ $invoice->invoice_number }}</strong>
                                    <small>Open {{ format_inr($invoice->balance) }}</small>
                                </span>
                                <input class="gr-input" inputmode="decimal" wire:model.live.debounce.300ms="received.{{ $invoice->id }}" placeholder="Received">
                            </label>
                            @error('received.'.$invoice->id) <div class="gr-error">{{ $message }}</div> @enderror
                        @endforeach
                    </div>
                    <div class="portal-onboard-duo">
                        <div>
                            <label class="gr-label">Total amount (₹)</label>
                            <input class="gr-input" inputmode="decimal" wire:model="amount" readonly>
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
                        </div>
                        <div>
                            <label class="gr-label">Bank transaction ID</label>
                            <input class="gr-input" wire:model="reference" placeholder="UTR, cheque no.">
                        </div>
                    </div>
                    @if (in_array($mode, ['CHEQUE', 'PDC'], true))
                        <div>
                            <label class="gr-label">Cheque date</label>
                            <input class="gr-input" type="date" wire:model="chequeDate">
                            @error('chequeDate') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                    @endif
                @endif
            @endif

            <div style="display:flex;gap:8px;justify-content:flex-end">
                <a class="gr-btn" href="{{ route('accounts.receivables') }}">Back</a>
                <button type="submit" class="gr-btn primary">Record collection</button>
            </div>
        </form>
    </div>
</section>

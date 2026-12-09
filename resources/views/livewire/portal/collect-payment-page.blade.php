<section class="portal-pad">
    <section class="portal-flow">
        <div class="portal-flow-head">
            <a href="{{ route('portal.customers.show', $customer) }}" class="portal-back" wire:navigate>
                <i data-lucide="arrow-left"></i> {{ $customer->name }}
            </a>
            <div class="portal-step-meta">Existing customer · Collect payment</div>
            <h1 class="portal-flow-title">Collect payment</h1>
            <p class="portal-flow-sub">Outstanding invoices for {{ $customer->name }}. Log what they committed to pay.</p>
        </div>

        @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif

        <div class="portal-flow-card" style="display:grid;gap:10px;margin-bottom:14px">
            @forelse ($invoices as $invoice)
                <div class="portal-row">
                    <div>
                        <strong class="gr-mono">{{ $invoice->invoice_number }}</strong>
                        <div class="gr-quiet">Due {{ $invoice->due_date?->format('d M Y') ?? '—' }}</div>
                    </div>
                    <b>{{ format_inr($invoice->balance) }}</b>
                </div>
            @empty
                <p class="gr-muted" style="margin:0">No outstanding invoice.</p>
            @endforelse
        </div>

        <div class="portal-flow-card" style="display:grid;gap:12px">
            <div class="portal-flow-field">
                <label class="gr-label">Amount</label>
                <input class="gr-input" type="number" step="0.01" min="0" wire:model="amount">
                @error('amount') <div class="gr-error">{{ $message }}</div> @enderror
            </div>
            <div class="portal-flow-field">
                <label class="gr-label">Expected date</label>
                <input class="gr-input" type="date" wire:model="expectedOn">
            </div>
            <div class="portal-flow-field">
                <label class="gr-label">Mode</label>
                <select class="gr-input" wire:model="mode">
                    @foreach ($modes as $item)
                        <option value="{{ $item->value }}">{{ $item->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="portal-flow-field">
                <label class="gr-label">Follow-up date</label>
                <input class="gr-input" type="date" wire:model="followUpOn">
            </div>
            <div class="portal-flow-field">
                <label class="gr-label">Note</label>
                <input class="gr-input" wire:model="note">
            </div>
            <button type="button" class="gr-btn primary" wire:click="save">Log commitment</button>
        </div>

        @if ($commitments->isNotEmpty())
            <div class="gr-kpi-label" style="margin:14px 0 8px">Logged</div>
            @foreach ($commitments as $commitment)
                <div class="portal-row">
                    <div>
                        <b>{{ format_inr($commitment->amount) }}</b>
                        <div class="gr-quiet">{{ $commitment->mode }} · expected {{ $commitment->expected_on?->format('d M') }} · follow up {{ $commitment->follow_up_on?->format('d M') }}</div>
                    </div>
                </div>
            @endforeach
        @endif
    </section>
</section>

<section class="portal-pad">
    <section class="portal-flow">
        <div class="portal-flow-head">
            <a href="{{ route('portal.customers.show', $customer) }}" class="portal-back" wire:navigate>
                <i data-lucide="arrow-left"></i> {{ $customer->name }}
            </a>
            <div class="portal-step-meta">Existing customer · Relationship visit</div>
            <h1 class="portal-flow-title">Relationship visit</h1>
            <p class="portal-flow-sub">Check in with {{ $customer->name }} — no order, no payment. Just the visit.</p>
        </div>

        <form wire:submit.prevent="save" class="portal-flow-card" style="display:grid;gap:14px">
            <div class="portal-flow-field">
                <label class="gr-label" for="customer_response">How did the visit go?</label>
                <textarea
                    id="customer_response"
                    class="gr-input portal-textarea"
                    rows="5"
                    wire:model.live="customer_response"
                    placeholder="Catch-up notes, feedback, next touchpoint…"
                    required
                ></textarea>
                @error('customer_response') <div class="gr-error">{{ $message }}</div> @enderror
            </div>

            <button type="submit" class="gr-btn primary">Save visit</button>
        </form>
    </section>
</section>

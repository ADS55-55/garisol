<section class="portal-pad">
    <section class="portal-flow">
        <div class="portal-flow-head">
            <a href="{{ route('portal.today') }}" class="portal-back" wire:navigate>
                <i data-lucide="arrow-left"></i> Today
            </a>
            @include('livewire.portal.partials.meet-progress', ['meetStep' => 1])
            <div class="portal-step-meta">Step 1 of 3 · Lead</div>
            <h1 class="portal-flow-title">Meet a new person</h1>
            <p class="portal-flow-sub">Capture the prospect. This is a lead — not a customer yet.</p>
        </div>

        <form wire:submit.prevent="createLead" class="portal-flow-card">
            <div class="portal-flow-field">
                <label class="gr-label" for="company_name">Company name</label>
                <input class="gr-input" id="company_name" type="text" wire:model.live="company_name" required autofocus autocomplete="organization">
                @error('company_name')<div class="gr-error">{{ $message }}</div>@enderror
            </div>

            <div class="portal-flow-field">
                <label class="gr-label" for="contact_name">Contact person</label>
                <input class="gr-input" id="contact_name" type="text" wire:model.live="contact_name" required autocomplete="name">
                @error('contact_name')<div class="gr-error">{{ $message }}</div>@enderror
            </div>

            <div class="portal-flow-field">
                <label class="gr-label" for="city">City</label>
                <input class="gr-input" id="city" type="text" wire:model.live="city" required>
                @error('city')<div class="gr-error">{{ $message }}</div>@enderror
            </div>

            <div class="portal-flow-field">
                <label class="gr-label" for="products_text">What they might buy</label>
                <textarea class="gr-input portal-textarea" id="products_text" wire:model.live="products_text" rows="2" placeholder="e.g. Softener, Reactive dyes"></textarea>
                @error('products_discussed')<div class="gr-error">{{ $message }}</div>@enderror
            </div>

            <div class="portal-flow-field">
                <label class="gr-label" for="lead_source_id">Source</label>
                <select class="gr-input" id="lead_source_id" wire:model.live="lead_source_id" required>
                    <option value="">Select…</option>
                    @foreach ($sources as $source)
                        <option value="{{ $source->id }}">{{ $source->name }}</option>
                    @endforeach
                </select>
                @error('lead_source_id')<div class="gr-error">{{ $message }}</div>@enderror
                @if ($sources->isEmpty())
                    <div class="gr-error">No source types yet. Ask admin to add them under Masters.</div>
                @endif
            </div>

            <div class="portal-flow-actions">
                <a href="{{ route('portal.today') }}" class="gr-btn" wire:navigate>Cancel</a>
                <button type="submit" class="gr-btn primary portal-flow-cta" @disabled($sources->isEmpty()) wire:loading.attr="disabled" wire:target="createLead">
                    <span wire:loading.remove wire:target="createLead">Continue</span>
                    <span wire:loading wire:target="createLead">Saving…</span>
                </button>
            </div>
        </form>
    </section>
</section>

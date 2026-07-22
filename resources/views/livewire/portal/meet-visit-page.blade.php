<section class="portal-pad">
    <section class="portal-flow">
        <div class="portal-flow-head">
            <a href="{{ route('portal.today') }}" class="portal-back" wire:navigate>
                <i data-lucide="arrow-left"></i> Today
            </a>
            @include('livewire.portal.partials.meet-progress', ['meetStep' => 2])
            <div class="portal-step-meta">Step 2 of 3 · First prospect</div>
            <h1 class="portal-flow-title">Log the visit</h1>
            <p class="portal-flow-sub">
                {{ $lead->company_name }}
                @if ($lead->city) · {{ $lead->city }} @endif
                @if ($lead->contact_name)
                    <span class="portal-flow-contact">{{ $lead->contact_name }}</span>
                @endif
            </p>
        </div>

        <form wire:submit.prevent="save" class="portal-flow-card">
            <div class="portal-flow-field">
                <span class="gr-label">Visit type</span>
                <div class="portal-pill-fixed">
                    <i data-lucide="map-pin"></i>
                    First prospect
                </div>
            </div>

            <div class="portal-flow-field">
                <label class="gr-label" for="customer_response">Customer response</label>
                <textarea
                    class="gr-input portal-textarea"
                    id="customer_response"
                    wire:model.live="customer_response"
                    rows="4"
                    placeholder="What did they say? Price concerns, product interest, timing…"
                    required
                ></textarea>
                @error('customer_response')<div class="gr-error">{{ $message }}</div>@enderror
            </div>

            <div class="portal-flow-field">
                <span class="gr-label">Outcome</span>
                <div class="portal-outcome-grid" role="radiogroup" aria-label="Visit outcome">
                    @foreach ($outcomes as $option)
                        <button
                            type="button"
                            class="portal-outcome {{ $outcome === $option['value'] ? 'is-selected' : '' }}"
                            wire:click.prevent="selectOutcome('{{ $option['value'] }}')"
                            role="radio"
                            aria-checked="{{ $outcome === $option['value'] ? 'true' : 'false' }}"
                        >
                            <span class="portal-outcome-icon"><i data-lucide="{{ $option['icon'] }}"></i></span>
                            <span class="portal-outcome-text">
                                <strong>{{ $option['label'] }}</strong>
                                <small>{{ $option['hint'] }}</small>
                            </span>
                        </button>
                    @endforeach
                </div>
                @error('outcome')<div class="gr-error">{{ $message }}</div>@enderror
            </div>

            @if ($outcome === 'NEGOTIATING')
                <div class="portal-negotiate" wire:key="negotiate-fields">
                    <div class="portal-flow-field">
                        <label class="gr-label" for="next_action">Next action</label>
                        <input
                            class="gr-input"
                            id="next_action"
                            type="text"
                            wire:model.live="next_action"
                            placeholder="e.g. Bring revised softener quote"
                            required
                        >
                        @error('next_action')<div class="gr-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="portal-flow-field">
                        <label class="gr-label" for="next_action_date">When should you come back?</label>
                        <input
                            class="gr-input"
                            id="next_action_date"
                            type="date"
                            wire:model.live="next_action_date"
                            min="{{ now()->toDateString() }}"
                            required
                        >
                        @error('next_action_date')<div class="gr-error">{{ $message }}</div>@enderror
                    </div>
                </div>
            @endif

            <div class="portal-flow-actions">
                <a href="{{ route('portal.today') }}" class="gr-btn" wire:navigate>Cancel</a>
                <button type="submit" class="gr-btn primary portal-flow-cta" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">
                        {{ $outcome === 'INTERESTED' ? 'Continue to onboarding' : 'Save visit' }}
                    </span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
            </div>
        </form>
    </section>
</section>

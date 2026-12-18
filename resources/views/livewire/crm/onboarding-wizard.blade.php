<div class="onboarding-shell">
<section class="{{ $portalMode ? 'portal-pad' : 'gr-content' }}">
    @if ($portalMode)
        <div class="portal-flow">
        <div class="portal-flow-head">
            @include('livewire.portal.partials.meet-progress', ['meetStep' => 3])
            <div class="portal-step-meta">Step 3 of 3 · Onboarding</div>
            <h1 class="portal-flow-title">Customer onboarding</h1>
            <p class="portal-flow-sub">
                {{ $lead?->company_name ?? 'New customer' }}
                @if ($lead?->city) · {{ $lead->city }} @endif
            </p>
            <p class="portal-flow-note">Finish KYC and commercial, then save. Documents are optional. They become a CRM customer straight away.</p>
        </div>
    @else
        <h1 class="gr-heading">{{ $lead ? 'Convert lead' : 'New customer onboarding' }}</h1>
        <p class="gr-subheading">
            Submit writes them as a <strong>CRM customer</strong> on 100% advance. Documents are optional. An actual customer is requested later and goes to L1.
        </p>
    @endif

    @if ($followUpError)
        <div class="gr-flash" style="border-color:rgba(220,90,90,.45);background:rgba(220,90,90,.12)">{{ $followUpError }}</div>
    @endif

    @if ($flash || session('portal_flash'))
        <div class="gr-flash {{ $portalMode ? 'portal-toast portal-toast--inline' : '' }}">{{ $flash ?: session('portal_flash') }}</div>
    @endif

    <div class="gr-wizard-steps {{ $portalMode ? 'portal-wizard-steps' : '' }}" aria-label="Onboarding steps">
        @foreach ($stepLabels as $n => $label)
            <div class="gr-wizard-step {{ $step === $n ? 'active' : ($step > $n ? 'done' : '') }}">
                {{ $n }}. {{ $label }}
            </div>
        @endforeach
    </div>

    @if ($step === 1)
            <div class="{{ $portalMode ? 'portal-flow-card portal-onboard-grid' : 'gr-card' }}" @unless($portalMode) style="display:grid;gap:12px" @endunless>
                <div>
                    <label class="gr-label">Legal / trade name</label>
                    <input class="gr-input" wire:model.live="form.name">
                    @error('form.name') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div class="portal-onboard-trio">
                    <div>
                        <label class="gr-label">GSTIN</label>
                        <input class="gr-input" wire:model.live="form.gstin" placeholder="15 chars or leave blank">
                        @error('gstin') <div class="gr-error">{{ $message }}</div> @enderror
                        @error('form.gstin') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">PAN</label>
                        <input class="gr-input" wire:model.live="form.pan" placeholder="Optional">
                        @error('pan') <div class="gr-error">{{ $message }}</div> @enderror
                        @error('form.pan') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div><label class="gr-label">MSME</label><input class="gr-input" wire:model.live="form.msme_no"></div>
                </div>
                <div>
                    <label class="gr-label">Address</label>
                    <textarea class="gr-input portal-textarea" wire:model.live="form.address" rows="3"></textarea>
                    @error('form.address') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div class="portal-onboard-trio">
                    <div>
                        <label class="gr-label">City</label>
                        <input class="gr-input" wire:model.live="form.city">
                        @error('form.city') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">State code</label>
                        <input class="gr-input" wire:model.live="form.state_code">
                        @error('form.state_code') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div><label class="gr-label">Email</label><input class="gr-input" wire:model.live="form.email"></div>
                </div>
                <div class="portal-onboard-duo">
                    <div>
                        <label class="gr-label">Contact name</label>
                        <input class="gr-input" wire:model.live="form.contact_name">
                        @error('form.contact_name') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">Phone</label>
                        <input class="gr-input" wire:model.live="form.phone" inputmode="tel">
                        @error('form.phone') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="portal-onboard-trio">
                    <div><label class="gr-label">Bank</label><input class="gr-input" wire:model.live="form.bank_details.bank_name"></div>
                    <div><label class="gr-label">Account no</label><input class="gr-input" wire:model.live="form.bank_details.account_no"></div>
                    <div><label class="gr-label">IFSC</label><input class="gr-input" wire:model.live="form.bank_details.ifsc"></div>
                </div>
            </div>
        @endif

        @if ($step === 2)
            <div class="{{ $portalMode ? 'portal-flow-card portal-onboard-grid' : 'gr-card' }}" @unless($portalMode) style="display:grid;gap:12px;max-width:760px" @endunless>
                <div>
                    <label class="gr-label">Payment term</label>
                    @if ($terms->count() === 1)
                        <div class="portal-visit-type">{{ $terms->first()->label }}</div>
                        <input type="hidden" wire:model="form.payment_term_id">
                    @else
                        <select class="gr-input" wire:model.live="form.payment_term_id">
                            <option value="">Select…</option>
                            @foreach ($terms as $term)
                                <option value="{{ $term->id }}">{{ $term->label }}</option>
                            @endforeach
                        </select>
                    @endif
                    @error('form.payment_term_id') <div class="gr-error">{{ $message }}</div> @enderror
                    <p class="gr-quiet" style="margin:6px 0 0">They onboard as a CRM customer on 100% advance. No credit limit or credit period. Grade is set later in Control.</p>
                </div>
                <p class="gr-quiet">Selling rates are quoted on the order. They have to sit above the Control buyer base. There is no customer price list.</p>
            </div>
        @endif

        @if ($step === 3)
            <div class="{{ $portalMode ? 'portal-flow-card portal-onboard-grid' : 'gr-card' }}" @unless($portalMode) style="display:grid;gap:12px;max-width:560px" @endunless>
                <div><label class="gr-label">GST certificate</label><input class="gr-input" type="file" wire:model="gst_cert"><div wire:loading wire:target="gst_cert" class="gr-quiet" style="font-size:11px">Uploading…</div></div>
                <div><label class="gr-label">PAN card</label><input class="gr-input" type="file" wire:model="pan_file"></div>
                <div><label class="gr-label">Cheque leaf</label><input class="gr-input" type="file" wire:model="cheque_leaf"></div>
                <p class="gr-muted" style="font-size:12px;margin:0">Optional. Save without files if you do not have them yet. They still become a CRM customer.</p>
            </div>
        @endif

        @if ($errors->any() && $step === 3)
            <div class="gr-flash" style="margin:0;border-color:rgba(220,90,90,.45);background:rgba(220,90,90,.12)">
                Fix these before saving:
                <ul style="margin:8px 0 0;padding-left:18px">
                    @foreach ($errors->all() as $message)
                        <li style="font-size:12px">{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="portal-onboard-actions">
            <div class="portal-onboard-actions-secondary">
                @if ($step > 1)
                    <button type="button" class="gr-btn" wire:click="prevStep">Back</button>
                @elseif ($portalMode && $lead)
                    <a href="{{ route('portal.meet.visit', $lead) }}" class="gr-btn" wire:navigate>Back to visit</a>
                @endif

                @if ($portalMode && $lead && $step < 3)
                    <button type="button" class="gr-btn" wire:click="openFollowUpModal">
                        Follow up later
                    </button>
                @endif
            </div>

            @if ($step < 3)
                <button type="button" class="gr-btn primary portal-onboard-continue" wire:click="nextStep" wire:loading.attr="disabled">
                    Continue to {{ $nextStepLabel }}
                </button>
            @else
                <button type="button" class="gr-btn primary portal-onboard-continue" wire:click="submit" wire:loading.attr="disabled">
                    Save as CRM customer
                </button>
            @endif
        </div>
    @if ($portalMode)
        </div>
    @endif
</section>

@if ($portalMode && $showFollowUpModal)
    <div
        class="gr-modal-backdrop portal-followup-modal"
        wire:key="onboarding-followup-modal"
        wire:click.self="closeFollowUpModal"
    >
        <div class="gr-modal portal-meet-modal" role="dialog" aria-modal="true" aria-labelledby="fu-title">
            <div class="gr-modal-head">
                <div>
                    <div class="portal-step-meta">After {{ $currentStepLabel }}</div>
                    <strong id="fu-title">Follow up later</strong>
                </div>
                <button type="button" class="gr-icon-btn" wire:click="closeFollowUpModal" aria-label="Close">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <form wire:submit.prevent="scheduleOnboardingFollowUp">
                <div class="gr-modal-body portal-meet-fields">
                    <p class="gr-muted portal-meet-hint">
                        Finish <strong>{{ $currentStepLabel }}</strong> on this page first.
                        Next visit resumes at <strong>{{ $nextStepLabel }}</strong>.
                    </p>
                    <div>
                        <label class="gr-label" for="follow_up_action">What to do next time</label>
                        <input class="gr-input" id="follow_up_action" type="text" wire:model="follow_up_action" required>
                        @error('follow_up_action')<div class="gr-error">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="gr-label" for="follow_up_date">When should you come back?</label>
                        <input class="gr-input" id="follow_up_date" type="date" wire:model="follow_up_date" min="{{ now()->toDateString() }}" required>
                        @error('follow_up_date')<div class="gr-error">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="closeFollowUpModal">Cancel</button>
                    <button type="submit" class="gr-btn primary" wire:loading.attr="disabled" wire:target="scheduleOnboardingFollowUp">
                        <span wire:loading.remove wire:target="scheduleOnboardingFollowUp">Save follow-up</span>
                        <span wire:loading wire:target="scheduleOnboardingFollowUp">Saving…</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif
</div>

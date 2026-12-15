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
            <p class="portal-flow-note">Finish steps in order: KYC → Commercial → Documents → Review.</p>
        </div>
    @else
        <h1 class="gr-heading">{{ $lead ? 'Convert lead' : 'New customer onboarding' }}</h1>
        <p class="gr-subheading">
            Submit creates an <strong>approval request</strong>, not a customer record.
            The customer is created only after final approval.
        </p>
    @endif

    @if ($followUpError)
        <div class="gr-flash" style="border-color:rgba(220,90,90,.45);background:rgba(220,90,90,.12)">{{ $followUpError }}</div>
    @endif

    @if ($flash || session('portal_flash'))
        <div class="gr-flash {{ $portalMode ? 'portal-toast portal-toast--inline' : '' }}">{{ $flash ?: session('portal_flash') }}
            @if ($submittedApprovalId)
                <div style="margin-top:6px">Approval #{{ $submittedApprovalId }}
                    @can('approvals.view')
                        · <a href="{{ route('command.approvals') }}" style="color:var(--green-light)">Open queue</a>
                    @endcan
                </div>
            @endif
        </div>
    @endif

    <div class="gr-wizard-steps {{ $portalMode ? 'portal-wizard-steps' : '' }}" aria-label="Onboarding steps">
        @foreach ($stepLabels as $n => $label)
            <div class="gr-wizard-step {{ $step === $n ? 'active' : ($step > $n ? 'done' : '') }}">
                {{ $n }}. {{ $label }}
            </div>
        @endforeach
    </div>

    @if ($submittedApprovalId)
        <div class="{{ $portalMode ? 'portal-flow-card' : 'gr-card' }}">
            <div class="gr-kpi-label">Pending approval</div>
            <p style="margin:10px 0 0;font-size:14px">Nothing has been written to the customers table yet. Track this in the Approvals queue.</p>
            <div class="gr-row" style="margin-top:16px">
                <a href="{{ $portalMode ? route('portal.today') : route('crm.leads') }}" class="gr-btn" @if($portalMode) wire:navigate @endif>
                    {{ $portalMode ? 'Back to Today' : 'Back to leads' }}
                </a>
                @can('approvals.view')
                    <a href="{{ route('command.approvals') }}" class="gr-btn primary">Go to approvals</a>
                @endcan
            </div>
        </div>
    @else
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
                    <select class="gr-input" wire:model.live="form.payment_term_id">
                        <option value="">Select…</option>
                        @foreach ($terms as $term)
                            <option value="{{ $term->id }}">{{ $term->label }} ({{ $term->credit_days }}d)</option>
                        @endforeach
                    </select>
                    @error('form.payment_term_id') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="gr-label">Credit limit (₹)</label>
                    <input class="gr-input" type="number" step="0.01" wire:model.live="form.credit_limit">
                    @error('form.credit_limit') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="gr-label">Credit period (days)</label>
                    <input class="gr-input" type="number" wire:model.live="form.credit_period_days">
                    @error('form.credit_period_days') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="gr-label">Grade</label>
                    <select class="gr-input" wire:model.live="form.grade_id">
                        @foreach ($grades as $grade)
                            <option value="{{ $grade->id }}">{{ $grade->code }} · {{ $grade->label }}</option>
                        @endforeach
                    </select>
                    @error('form.grade_id') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="gr-label">Rates</label>
                    <div class="pl-modes">
                        <button type="button" class="{{ ($form['price_mode'] ?? 'master') === 'master' ? 'on' : '' }}" wire:click="$set('form.price_mode', 'master')">Master rate</button>
                        <button type="button" class="{{ ($form['price_mode'] ?? '') === 'master_custom' ? 'on' : '' }}" wire:click="$set('form.price_mode', 'master_custom')">Master + custom</button>
                        <button type="button" class="{{ ($form['price_mode'] ?? '') === 'custom' ? 'on' : '' }}" wire:click="$set('form.price_mode', 'custom')">Custom rate</button>
                    </div>
                    <p class="gr-quiet">
                        @if (($form['price_mode'] ?? 'master') === 'master')
                            Every product uses the master rate set on the product.
                        @elseif (($form['price_mode'] ?? '') === 'master_custom')
                            Blank lines stay on the master rate. Fill a line only where this customer differs.
                        @else
                            Enter a rate for every product. These replace the master rate for this customer.
                        @endif
                    </p>
                </div>
                @if (($form['price_mode'] ?? 'master') !== 'master')
                    <div class="pl-rate-list">
                        @foreach ($products as $product)
                            <div class="pl-rate-row">
                                <div>
                                    <b>{{ $product->name }}</b>
                                    <span>{{ $product->item_code }} · Master {{ format_inr($product->standard_price) }}</span>
                                </div>
                                <input class="gr-input" type="number" step="0.01" min="0" placeholder="{{ ($form['price_mode'] ?? '') === 'custom' ? 'Rate' : 'Master' }}" wire:model="form.price_rates.{{ $product->id }}">
                            </div>
                        @endforeach
                    </div>
                    @error('form.price_rates') <div class="gr-error">{{ $message }}</div> @enderror
                @endif
            </div>
        @endif

        @if ($step === 3)
            <div class="{{ $portalMode ? 'portal-flow-card portal-onboard-grid' : 'gr-card' }}" @unless($portalMode) style="display:grid;gap:12px;max-width:560px" @endunless>
                <div><label class="gr-label">GST certificate</label><input class="gr-input" type="file" wire:model="gst_cert"><div wire:loading wire:target="gst_cert" class="gr-quiet" style="font-size:11px">Uploading…</div></div>
                <div><label class="gr-label">PAN card</label><input class="gr-input" type="file" wire:model="pan_file"></div>
                <div><label class="gr-label">Cheque leaf</label><input class="gr-input" type="file" wire:model="cheque_leaf"></div>
                <p class="gr-muted" style="font-size:12px;margin:0">Documents attach to the approval request. You can follow up later if files are missing.</p>
            </div>
        @endif

        @if ($step === 4)
            <div class="{{ $portalMode ? 'portal-flow-card' : 'gr-card' }}">
                <div class="gr-risk-strip">Submitting will open a NEW_CUSTOMER approval in Command → Approvals. No customer code is issued until approval completes.</div>

                @if ($errors->any())
                    <div class="gr-flash" style="margin:12px 0;border-color:rgba(220,90,90,.45);background:rgba(220,90,90,.12)">
                        Fix these before submitting:
                        <ul style="margin:8px 0 0;padding-left:18px">
                            @foreach ($errors->all() as $message)
                                <li style="font-size:12px">{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="gr-delta">
                    <div class="gr-delta-pane">
                        <div class="gr-kpi-label" style="margin-bottom:8px">KYC</div>
                        <div>{{ $form['name'] }}</div>
                        <div class="gr-muted">{{ $form['gstin'] ?: 'No GSTIN' }} · {{ $form['city'] }}</div>
                        <div class="gr-muted">{{ $form['contact_name'] }} · {{ $form['phone'] }}</div>
                    </div>
                    <div class="gr-delta-pane">
                        <div class="gr-kpi-label" style="margin-bottom:8px">Commercial</div>
                        <div>Limit {{ format_inr($form['credit_limit']) }}</div>
                        <div class="gr-muted">{{ $form['credit_period_days'] }} days · term #{{ $form['payment_term_id'] }}</div>
                        <div class="gr-muted">Grade {{ $grades->firstWhere('id', (int) ($form['grade_id'] ?? 0))?->code ?? 'C' }}</div>
                        <div class="gr-muted">
                            @if (($form['price_mode'] ?? 'master') === 'custom') Custom rates
                            @elseif (($form['price_mode'] ?? '') === 'master_custom') Master rate, plus custom lines
                            @else Master rate
                            @endif
                        </div>
                        @if ($lead)
                            <div class="gr-muted" style="margin-top:8px">Lead visits: {{ $lead->visits()->count() }} · Met by {{ $lead->metBy?->name }}</div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <div class="portal-onboard-actions">
            <div class="portal-onboard-actions-secondary">
                @if ($step > 1)
                    <button type="button" class="gr-btn" wire:click="prevStep">Back</button>
                @elseif ($portalMode && $lead)
                    <a href="{{ route('portal.meet.visit', $lead) }}" class="gr-btn" wire:navigate>Back to visit</a>
                @endif

                @if ($portalMode && $lead && ! $submittedApprovalId && $step < 4)
                    <button type="button" class="gr-btn" wire:click="openFollowUpModal">
                        Follow up later
                    </button>
                @endif
            </div>

            @if ($step < 4)
                <button type="button" class="gr-btn primary portal-onboard-continue" wire:click="nextStep" wire:loading.attr="disabled">
                    Continue to {{ $nextStepLabel }}
                </button>
            @else
                <button type="button" class="gr-btn primary portal-onboard-continue" wire:click="submit" wire:loading.attr="disabled">
                    Submit for approval
                </button>
            @endif
        </div>
    @endif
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

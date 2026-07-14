<section class="gr-content">
    <h1 class="gr-heading">{{ $lead ? 'Convert lead' : 'New customer onboarding' }}</h1>
    <p class="gr-subheading">
        Submit creates an <strong>approval request</strong>, not a customer record.
        The customer is created only after final approval.
    </p>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}
            @if ($submittedApprovalId)
                <div style="margin-top:6px">Approval #{{ $submittedApprovalId }}
                    @can('approvals.view')
                        · <a href="{{ route('command.approvals') }}" style="color:var(--green-light)">Open queue</a>
                    @endcan
                </div>
            @endif
        </div>
    @endif

    <div class="gr-wizard-steps">
        @foreach ([1 => 'KYC', 2 => 'Commercial', 3 => 'Documents', 4 => 'Review'] as $n => $label)
            <div class="gr-wizard-step {{ $step === $n ? 'active' : ($step > $n ? 'done' : '') }}">{{ $n }}. {{ $label }}</div>
        @endforeach
    </div>

    @if ($submittedApprovalId)
        <div class="gr-card">
            <div class="gr-kpi-label">Pending approval</div>
            <p style="margin:10px 0 0;font-size:14px">Nothing has been written to the customers table yet. Track this in the Approvals queue.</p>
            <div class="gr-row" style="margin-top:16px">
                <a href="{{ route('crm.leads') }}" class="gr-btn">Back to leads</a>
                @can('approvals.view')
                    <a href="{{ route('command.approvals') }}" class="gr-btn primary">Go to approvals</a>
                @endcan
            </div>
        </div>
    @else
        @if ($step === 1)
            <div class="gr-card" style="display:grid;gap:12px">
                <div><label class="gr-label">Legal / trade name</label><input class="gr-input" wire:model="form.name">@error('name') <div class="gr-error">{{ $message }}</div> @enderror</div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
                    <div><label class="gr-label">GSTIN</label><input class="gr-input" wire:model="form.gstin"></div>
                    <div><label class="gr-label">PAN</label><input class="gr-input" wire:model="form.pan"></div>
                    <div><label class="gr-label">MSME</label><input class="gr-input" wire:model="form.msme_no"></div>
                </div>
                <div><label class="gr-label">Address</label><textarea class="gr-input" wire:model="form.address"></textarea>@error('address') <div class="gr-error">{{ $message }}</div> @enderror</div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
                    <div><label class="gr-label">City</label><input class="gr-input" wire:model="form.city"></div>
                    <div><label class="gr-label">State code</label><input class="gr-input" wire:model="form.state_code"></div>
                    <div><label class="gr-label">Email</label><input class="gr-input" wire:model="form.email"></div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div><label class="gr-label">Contact name</label><input class="gr-input" wire:model="form.contact_name"></div>
                    <div><label class="gr-label">Phone</label><input class="gr-input" wire:model="form.phone"></div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
                    <div><label class="gr-label">Bank</label><input class="gr-input" wire:model="form.bank_details.bank_name"></div>
                    <div><label class="gr-label">Account no</label><input class="gr-input" wire:model="form.bank_details.account_no"></div>
                    <div><label class="gr-label">IFSC</label><input class="gr-input" wire:model="form.bank_details.ifsc"></div>
                </div>
            </div>
        @endif

        @if ($step === 2)
            <div class="gr-card" style="display:grid;gap:12px;max-width:560px">
                <div>
                    <label class="gr-label">Payment term</label>
                    <select class="gr-input" wire:model="form.payment_term_id">
                        <option value="">Select…</option>
                        @foreach ($terms as $term)
                            <option value="{{ $term->id }}">{{ $term->label }} ({{ $term->credit_days }}d)</option>
                        @endforeach
                    </select>
                    @error('payment_term_id') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div><label class="gr-label">Credit limit (₹)</label><input class="gr-input" type="number" step="0.01" wire:model="form.credit_limit">@error('credit_limit') <div class="gr-error">{{ $message }}</div> @enderror</div>
                <div><label class="gr-label">Credit period (days)</label><input class="gr-input" type="number" wire:model="form.credit_period_days">@error('credit_period_days') <div class="gr-error">{{ $message }}</div> @enderror</div>
            </div>
        @endif

        @if ($step === 3)
            <div class="gr-card" style="display:grid;gap:12px;max-width:560px">
                <div><label class="gr-label">GST certificate</label><input class="gr-input" type="file" wire:model="gst_cert"><div wire:loading wire:target="gst_cert" class="gr-quiet" style="font-size:11px">Uploading…</div></div>
                <div><label class="gr-label">PAN card</label><input class="gr-input" type="file" wire:model="pan_file"></div>
                <div><label class="gr-label">Cheque leaf</label><input class="gr-input" type="file" wire:model="cheque_leaf"></div>
                <p class="gr-muted" style="font-size:12px;margin:0">Documents attach to the approval request and transfer to the customer on approval.</p>
            </div>
        @endif

        @if ($step === 4)
            <div class="gr-card">
                <div class="gr-risk-strip">Submitting will open a NEW_CUSTOMER approval. No customer code is issued until approval completes.</div>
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
                        @if ($lead)
                            <div class="gr-muted" style="margin-top:8px">Lead visits: {{ $lead->visits()->count() }} · Met by {{ $lead->metBy?->name }}</div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <div class="gr-row" style="margin-top:16px">
            @if ($step > 1)
                <button type="button" class="gr-btn" wire:click="prevStep">Back</button>
            @endif
            @if ($step < 4)
                <button type="button" class="gr-btn primary" wire:click="nextStep">Continue</button>
            @else
                <button type="button" class="gr-btn primary" wire:click="submit">Submit for approval</button>
            @endif
        </div>
    @endif
</section>

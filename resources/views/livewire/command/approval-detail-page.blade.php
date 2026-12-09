@php
    $company = $payload['name'] ?? 'New customer';
    $bank = is_array($payload['bank_details'] ?? null) ? $payload['bank_details'] : [];
    $statusLabel = str_replace('_', ' ', $approval->status->value);
    $display = fn ($value) => filled($value) ? $value : '—';
@endphp

<section class="gr-content apd-page">
    <div class="apd-nav">
        <a href="{{ route('command.approvals', ['typeFilter' => $approval->type->value]) }}" class="apd-back">
            <i data-lucide="arrow-left"></i>
            Back to Approvals
        </a>
    </div>

    <header class="apd-hero">
        <div class="apd-hero-main">
            <div class="apd-eyebrow">
                <span class="appr-pill">{{ $approval->type->label() }}</span>
                <span class="appr-status {{ $approval->status === \App\Enums\ApprovalStatus::PENDING_L2 ? 'warn' : '' }}">{{ $statusLabel }}</span>
                @if ($escalated)
                    <span class="appr-status warn">Escalated</span>
                @endif
            </div>
            <h1 class="apd-title">{{ $company }}</h1>
            <p class="apd-meta">
                Requested by <strong>{{ $approval->requestedBy?->name ?? 'Unknown' }}</strong>
                · {{ $approval->created_at?->timezone('Asia/Kolkata')->format('d M Y · H:i') }}
                · Approval #{{ $approval->id }}
            </p>
        </div>
    </header>

    <div class="gr-grid-3" style="margin:12px 0">
        <div class="gr-card">
            <h3>Requested vs standard</h3>
            @foreach ($payload as $key => $value)
                @continue(is_array($value))
                <div class="gr-between" style="padding:4px 0">
                    <span>{{ str_replace('_', ' ', $key) }}</span>
                    <span><b>{{ $display($value) }}</b> <span class="gr-quiet">{{ $display($standard[$key] ?? $context[$key] ?? null) }}</span></span>
                </div>
            @endforeach
        </div>
        @if ($risk)
            <div class="gr-card">
                <h3>Risk</h3>
                <div>Outstanding {{ format_inr($risk['outstanding']) }}</div>
                <div>Overdue {{ $risk['overdue_days'] }} days</div>
                <div>Grade {{ $risk['grade'] ?: '—' }} · Bounces {{ $risk['bounces'] }}</div>
            </div>
            <div class="gr-card">
                <h3>Interaction history</h3>
                @foreach ($risk['visits'] as $visit)<div class="gr-quiet">Visit {{ $visit->visit_date?->format('d M Y') }}</div>@endforeach
                @foreach ($risk['orders'] as $order)<div class="gr-quiet">Order {{ $order->so_number }}</div>@endforeach
                @foreach ($risk['receipts'] as $receipt)<div class="gr-quiet">Payment {{ $receipt->receipt_number }} {{ format_inr($receipt->amount) }}</div>@endforeach
            </div>
        @endif
    </div>

    @if (($context['risk_summary'] ?? null))
        <div class="gr-risk-strip">{{ $context['risk_summary'] }}</div>
    @endif

    <div class="apd-layout {{ $canAct ? 'has-actions' : '' }}">
        <div class="apd-main">
            @if ($isNewCustomer)
                <section class="apd-card">
                    <h2 class="apd-card-title">Company &amp; KYC</h2>
                    <div class="apd-grid">
                        <div class="apd-field">
                            <span class="apd-label">Company name</span>
                            <span class="apd-value">{{ $display($payload['name'] ?? null) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">GSTIN</span>
                            <span class="apd-value">{{ $display($payload['gstin'] ?? null) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">PAN</span>
                            <span class="apd-value">{{ $display($payload['pan'] ?? null) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">MSME no.</span>
                            <span class="apd-value">{{ $display($payload['msme_no'] ?? null) }}</span>
                        </div>
                        <div class="apd-field apd-span-2">
                            <span class="apd-label">Address</span>
                            <span class="apd-value">{{ $display($payload['address'] ?? null) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">City</span>
                            <span class="apd-value">{{ $display($payload['city'] ?? null) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">State code</span>
                            <span class="apd-value">{{ $display($payload['state_code'] ?? null) }}</span>
                        </div>
                    </div>
                </section>

                <section class="apd-card">
                    <h2 class="apd-card-title">Contact</h2>
                    <div class="apd-grid">
                        <div class="apd-field">
                            <span class="apd-label">Contact name</span>
                            <span class="apd-value">{{ $display($payload['contact_name'] ?? null) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">Phone</span>
                            <span class="apd-value">{{ $display($payload['phone'] ?? null) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">Email</span>
                            <span class="apd-value">{{ $display($payload['email'] ?? null) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">Account owner</span>
                            <span class="apd-value">{{ $display($owner?->name) }}</span>
                        </div>
                    </div>
                </section>

                <section class="apd-card">
                    <h2 class="apd-card-title">Commercial terms</h2>
                    <div class="apd-grid">
                        <div class="apd-field">
                            <span class="apd-label">Credit limit</span>
                            <span class="apd-value apd-emphasis">{{ format_inr($payload['credit_limit'] ?? 0) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">Credit period</span>
                            <span class="apd-value">{{ isset($payload['credit_period_days']) ? $payload['credit_period_days'].' days' : '—' }}</span>
                        </div>
                        <div class="apd-field apd-span-2">
                            <span class="apd-label">Payment term</span>
                            <span class="apd-value">{{ $display($paymentTerm?->label) }}</span>
                        </div>
                    </div>
                </section>

                <section class="apd-card">
                    <h2 class="apd-card-title">Bank details</h2>
                    <div class="apd-grid">
                        <div class="apd-field">
                            <span class="apd-label">Bank name</span>
                            <span class="apd-value">{{ $display($bank['bank_name'] ?? null) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">Account number</span>
                            <span class="apd-value">{{ $display($bank['account_no'] ?? null) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">IFSC</span>
                            <span class="apd-value">{{ $display($bank['ifsc'] ?? null) }}</span>
                        </div>
                    </div>
                </section>

                <section class="apd-card">
                    <h2 class="apd-card-title">Documents</h2>
                    <div class="apd-docs">
                        @foreach ($documents as $label => $media)
                            <div class="apd-doc">
                                <div>
                                    <div class="apd-label">{{ $label }}</div>
                                    <div class="apd-value">{{ $media?->file_name ?? 'Not uploaded' }}</div>
                                </div>
                                @if ($media)
                                    <a class="gr-btn" href="{{ $media->getUrl() }}" target="_blank" rel="noopener">View</a>
                                @else
                                    <span class="apd-muted">—</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="apd-card">
                    <h2 class="apd-card-title">Visit context</h2>
                    <div class="apd-grid">
                        <div class="apd-field">
                            <span class="apd-label">Met by</span>
                            <span class="apd-value">{{ $display($context['met_by'] ?? null) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">Lead visits</span>
                            <span class="apd-value">{{ $context['lead_visit_count'] ?? 0 }}</span>
                        </div>
                    </div>
                </section>
            @else
                <section class="apd-card">
                    <h2 class="apd-card-title">Request details</h2>
                    <p class="apd-muted" style="margin-bottom:14px">Structured layout for this approval type will be added next. Showing a clean summary for now.</p>
                    <div class="apd-grid">
                        @foreach ($payload as $key => $value)
                            @if ($key === 'bank_details' && is_array($value))
                                @foreach ($value as $bankKey => $bankValue)
                                    <div class="apd-field">
                                        <span class="apd-label">{{ str_replace('_', ' ', ucfirst($bankKey)) }}</span>
                                        <span class="apd-value">{{ $display($bankValue) }}</span>
                                    </div>
                                @endforeach
                            @elseif (! is_array($value))
                                <div class="apd-field">
                                    <span class="apd-label">{{ str_replace('_', ' ', ucfirst($key)) }}</span>
                                    <span class="apd-value">{{ $display($value) }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endif

            @unless ($isPending)
                <section class="apd-card">
                    <h2 class="apd-card-title">Decision trail</h2>
                    <div class="apd-trail">
                        <div>
                            <span class="apd-label">L1</span>
                            <span class="apd-value">{{ $approval->l1By?->name ?? '—' }}@if($approval->l1_note) · {{ $approval->l1_note }}@endif</span>
                        </div>
                        <div>
                            <span class="apd-label">L2</span>
                            <span class="apd-value">{{ $approval->l2By?->name ?? '—' }}@if($approval->l2_note) · {{ $approval->l2_note }}@endif</span>
                        </div>
                    </div>
                </section>
            @endunless
        </div>

        @if ($canAct)
            <aside class="apd-actions">
                <div class="apd-actions-card">
                    <h2 class="apd-card-title">Decision</h2>
                    <p class="apd-muted" style="margin-bottom:12px">Approve to create the customer, or reject / send back with a note.</p>

                    <div style="margin-bottom:12px">
                        <label class="gr-label">Note</label>
                        <textarea class="gr-input apd-note" wire:model="note" placeholder="Required for reject / send back"></textarea>
                        @error('note') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>

                    @if ($showModify)
                        <div class="apd-modify">
                            <div class="apd-label" style="margin-bottom:10px">Modifications</div>
                            @foreach ($modifications as $key => $value)
                                @if (is_scalar($value) || is_null($value))
                                    <div style="margin-bottom:8px">
                                        <label class="gr-label">{{ str_replace('_', ' ', ucfirst($key)) }}</label>
                                        <input class="gr-input sm" wire:model="modifications.{{ $key }}">
                                    </div>
                                @endif
                            @endforeach
                            <div class="apd-action-row">
                                <button type="button" class="gr-btn primary" wire:click="approveWithModification">Confirm modified approval</button>
                                <button type="button" class="gr-btn" wire:click="$set('showModify', false)">Cancel</button>
                            </div>
                        </div>
                    @else
                        <div class="apd-action-stack">
                            <button type="button" class="gr-btn primary" wire:click="approve">Approve</button>
                            <button type="button" class="gr-btn" wire:click="$set('showModify', true)">Approve w/ modification</button>
                            <button type="button" class="gr-btn danger" wire:click="reject">Reject</button>
                            <button type="button" class="gr-btn" wire:click="sendBack">Send back</button>
                        </div>
                    @endif
                </div>
            </aside>
        @endif
    </div>
</section>

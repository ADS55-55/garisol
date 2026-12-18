@php
    $company = $headline;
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
            @forelse ($rows as $row)
                <div class="gr-between" style="padding:4px 0;gap:12px">
                    <span>{{ $row['label'] }}</span>
                    <span><b>{{ $row['requested'] }}</b> <span class="gr-quiet">{{ $row['standard'] }}</span></span>
                </div>
            @empty
                <p class="gr-muted">No comparison values on this request.</p>
            @endforelse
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
            @if ($isSampleIssue)
                <section class="apd-card">
                    <h2 class="apd-card-title">Sample request</h2>
                    <div class="apd-grid">
                        <div class="apd-field">
                            <span class="apd-label">Sample</span>
                            <span class="apd-value">{{ $display($payload['sample_no'] ?? null) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">Party</span>
                            <span class="apd-value">{{ $display($payload['customer_name'] ?? null) }} · {{ ($payload['party_type'] ?? '') === 'lead' ? 'New lead' : 'Existing customer' }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">Material</span>
                            <span class="apd-value">{{ $display($payload['item_code'] ?? null) }} {{ $display($payload['product_name'] ?? null) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">Batch</span>
                            <span class="apd-value">{{ $display($payload['batch_no'] ?? null) }} · {{ $display($context['warehouse'] ?? null) }} {{ $display($context['bin'] ?? null) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">Quantity</span>
                            <span class="apd-value">{{ $display($payload['qty'] ?? null) }} {{ $display($payload['unit'] ?? null) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">Cost</span>
                            <span class="apd-value">{{ format_inr((float) ($payload['cost'] ?? 0)) }}</span>
                        </div>
                        <div class="apd-field">
                            <span class="apd-label">Feedback needed</span>
                            <span class="apd-value">{{ $display($payload['feedback_needed'] ?? null) }}</span>
                        </div>
                    </div>
                </section>
            @endif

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
                        <div class="apd-field apd-span-2">
                            <span class="apd-label">Grade</span>
                            @if ($canAct && $canGrade)
                                <select class="gr-input" wire:model="modifications.grade_id">
                                    @foreach ($grades as $grade)
                                        <option value="{{ $grade->id }}">{{ $grade->code }} · {{ $grade->label }}</option>
                                    @endforeach
                                </select>
                            @else
                                @php $shownGrade = $grades->firstWhere('id', (int) ($payload['grade_id'] ?? 0)); @endphp
                                <span class="apd-value">{{ $shownGrade ? $shownGrade->code.' · '.$shownGrade->label : 'C' }}</span>
                            @endif
                        </div>
                        @if ($approval->type === \App\Enums\ApprovalType::NEW_CUSTOMER)
                        <div class="apd-field apd-span-2">
                            <span class="apd-label">Rates</span>
                            <span class="apd-value">
                                @php
                                    $mode = $payload['price_mode'] ?? 'master';
                                    $chosen = collect($payload['price_rates'] ?? [])->filter(fn ($rate) => $rate !== null && $rate !== '');
                                    $rateNames = $chosen->isEmpty()
                                        ? collect()
                                        : \App\Models\Product::query()->whereIn('id', $chosen->keys())->pluck('name', 'id');
                                @endphp
                                @if ($mode === 'custom') Custom rate on every product
                                @elseif ($mode === 'master_custom') Master rate, with {{ $chosen->count() }} custom line{{ $chosen->count() === 1 ? '' : 's' }}
                                @else Master rate
                                @endif
                                @foreach ($chosen as $productId => $rate)
                                    <div class="gr-muted">{{ $rateNames[$productId] ?? 'Product' }} · {{ format_inr($rate) }}</div>
                                @endforeach
                            </span>
                        </div>
                        @endif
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
                    <div class="apd-grid">
                        @forelse ($rows as $row)
                            <div class="apd-field">
                                <span class="apd-label">{{ $row['label'] }}</span>
                                <span class="apd-value">{{ $row['requested'] }}</span>
                            </div>
                        @empty
                            <p class="apd-muted">No extra detail on this request.</p>
                        @endforelse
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
                    <p class="apd-muted" style="margin-bottom:12px">{{ $decisionCopy }}</p>

                    <div style="margin-bottom:12px">
                        <label class="gr-label">Note</label>
                        <textarea class="gr-input apd-note" wire:model="note" placeholder="Required for reject / send back"></textarea>
                        @error('note') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>

                    @if ($showModify)
                        <div class="apd-modify">
                            <div class="apd-label" style="margin-bottom:10px">Modifications</div>
                            @foreach ($modifications as $key => $value)
                                @if ((is_scalar($value) || is_null($value)) && ! str_starts_with((string) $key, 'line_rate_'))
                                    <div style="margin-bottom:8px">
                                        <label class="gr-label">{{ $key === 'intra_state' ? 'Supply' : str_replace('_', ' ', ucfirst($key)) }}</label>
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

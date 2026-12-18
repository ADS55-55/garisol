<section class="gr-content leads-page">
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="leads-kpi-grid">
        @foreach ($stages as $stageOption)
            @php
                $active = $activeStage === $stageOption['key'];
                $tone = match ($stageOption['key']) {
                    'OPEN' => 'open',
                    'CONVERTING' => 'converting',
                    'CONVERTED' => 'converted',
                    'DROPPED' => 'dropped',
                    default => 'all',
                };
                $icon = match ($stageOption['key']) {
                    'OPEN' => 'user-plus',
                    'CONVERTING' => 'arrow-left-right',
                    'CONVERTED' => 'user-check',
                    'DROPPED' => 'user-minus',
                    default => 'layout-grid',
                };
                $stageUrl = $stageOption['key'] === 'all'
                    ? route('crm.leads')
                    : route('crm.leads', ['stage' => $stageOption['key']]);
            @endphp
            <a
                href="{{ $stageUrl }}"
                class="leads-kpi {{ $active ? 'is-active' : '' }} tone-{{ $tone }}"
                wire:navigate
            >
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">{{ $stageOption['label'] }}</span>
                    <span class="leads-kpi-icon"><i data-lucide="{{ $icon }}"></i></span>
                </div>
                <div class="leads-kpi-value">{{ number_format($counts[$stageOption['key']] ?? 0) }}</div>
                <div class="leads-kpi-foot">
                    {{ $active ? 'Showing now' : 'View list' }}
                </div>
            </a>
        @endforeach
    </div>

    <div class="leads-toolbar">
        <div class="leads-filter-row">
            @foreach ($stages as $stageOption)
                @php
                    $stageUrl = $stageOption['key'] === 'all'
                        ? route('crm.leads')
                        : route('crm.leads', ['stage' => $stageOption['key']]);
                @endphp
                <a
                    href="{{ $stageUrl }}"
                    class="leads-filter-btn {{ $activeStage === $stageOption['key'] ? 'is-active' : '' }}"
                    wire:navigate
                >{{ $stageOption['label'] }}</a>
            @endforeach
        </div>
        <div class="leads-search-wrap">
            <i data-lucide="search"></i>
            <input
                type="search"
                class="leads-search"
                placeholder="Search company, contact, city…"
                wire:model.live.debounce.300ms="search"
            >
        </div>
        <div class="leads-head-actions">
            <div class="leads-sort-toggle" role="group" aria-label="Sort by date">
                <button type="button" class="leads-sort-btn {{ $isLatest ? 'is-active' : '' }}" wire:click="sortLatest">Latest</button>
                <button type="button" class="leads-sort-btn {{ ! $isLatest ? 'is-active' : '' }}" wire:click="sortOldest">Oldest</button>
            </div>
            @can('create', App\Models\Lead::class)
                <button type="button" class="gr-btn primary" wire:click="openCreate">
                    <i data-lucide="plus"></i> New lead
                </button>
            @endcan
        </div>
    </div>

    <div class="gr-table-wrap leads-table-wrap">
        <table class="gr-table leads-table">
            <thead>
                <tr>
                    <th>Company</th>
                    <th>Contact</th>
                    <th>City</th>
                    <th>Source</th>
                    <th>Met by</th>
                    <th>Visits</th>
                    <th>Stage</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($leads as $lead)
                    <tr wire:key="lead-row-{{ $lead->id }}">
                        <td>
                            <div class="leads-company">{{ $lead->company_name }}</div>
                        </td>
                        <td>
                            <div class="leads-contact">{{ $lead->contact_name }}</div>
                            @if ($lead->phone)
                                <div class="leads-muted">{{ $lead->phone }}</div>
                            @endif
                        </td>
                        <td class="leads-cell">{{ $lead->city }}</td>
                        <td>
                            @if ($lead->leadSource?->name || $lead->source)
                                <span class="leads-source">{{ $lead->leadSource?->name ?? $lead->source }}</span>
                            @else
                                <span class="leads-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <div class="leads-agent">
                                <span class="gr-avatar" style="width:22px;height:22px;font-size:9px">
                                    {{ strtoupper(substr($lead->metBy?->name ?? '?', 0, 2)) }}
                                </span>
                                <span>{{ $lead->metBy?->name ?? '—' }}</span>
                            </div>
                        </td>
                        <td class="gr-mono leads-cell">{{ $lead->visits_count }}</td>
                        <td>
                            @php
                                $stageClass = match ($lead->status) {
                                    \App\Enums\LeadStatus::OPEN => 'stage-open',
                                    \App\Enums\LeadStatus::CONVERTING => 'stage-converting',
                                    \App\Enums\LeadStatus::CONVERTED => 'stage-converted',
                                    \App\Enums\LeadStatus::DROPPED => 'stage-dropped',
                                    default => '',
                                };
                            @endphp
                            <span class="leads-stage-pill {{ $stageClass }}">{{ $lead->status->value }}</span>
                        </td>
                        <td>
                            <div class="cust-actions">
                                <button type="button" class="gr-btn sm" wire:click="openDetail({{ $lead->id }})">Details</button>
                                @if ($lead->crm_customer_id)
                                    <a class="gr-btn sm" href="{{ route('crm.customers.show', $lead->crm_customer_id) }}">CRM customer</a>
                                @elseif ($lead->status === \App\Enums\LeadStatus::OPEN)
                                    @can('create', App\Models\Customer::class)
                                        <a class="gr-btn primary sm" href="{{ route('crm.onboarding', $lead) }}">Convert</a>
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="leads-empty">
                                <div class="gr-kpi-label">No leads here</div>
                                <p class="gr-muted" style="margin:6px 0 0;font-size:13px">
                                    Try another filter, or create a new lead.
                                </p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="leads-footer">
        <x-data-table-pagination :paginator="$leads" />
    </div>

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head">
                    <strong>{{ $modalStep === 'visit' ? 'Save the visit' : 'New lead' }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    @if ($modalStep === 'visit')
                        <p class="gr-quiet" style="margin:0">Interested puts them on CRM customers. Anything else keeps them as a lead.</p>
                        <div>
                            <label class="gr-label">What they said</label>
                            <textarea class="gr-input" wire:model="visitResponse" rows="3" style="height:auto;padding:10px 12px"></textarea>
                            @error('visitResponse')<div class="gr-error">{{ $message }}</div>@enderror
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px">
                            @foreach (['INTERESTED' => 'Interested', 'NEGOTIATING' => 'Negotiating', 'NOT_INTERESTED' => 'Not interested'] as $value => $label)
                                <button type="button" class="gr-btn {{ $visitOutcome === $value ? 'primary' : '' }}" wire:click="$set('visitOutcome', '{{ $value }}')" @disabled($giveSample)>{{ $label }}</button>
                            @endforeach
                        </div>
                        @error('visitOutcome')<div class="gr-error">{{ $message }}</div>@enderror
                        <label class="gr-row">
                            <input type="checkbox" class="gr-check" wire:model.live="giveSample">
                            Give sample
                        </label>
                        @if ($giveSample)
                            <p class="gr-quiet" style="margin:0">Outcome is set to Negotiating. After you save, pick material and quantity from inventory. The sample is marked as given only after approval and issue.</p>
                        @endif
                    @else
                    <div>
                        <label class="gr-label">Company</label>
                        <input class="gr-input" wire:model="form.company_name">
                        @error('company_name')<div class="gr-error">{{ $message }}</div>@enderror
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div>
                            <label class="gr-label">Contact</label>
                            <input class="gr-input" wire:model="form.contact_name">
                            @error('contact_name')<div class="gr-error">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="gr-label">Phone</label>
                            <input class="gr-input" wire:model="form.phone">
                            @error('phone')<div class="gr-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div>
                            <label class="gr-label">City</label>
                            <input class="gr-input" wire:model="form.city">
                            @error('city')<div class="gr-error">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="gr-label">Source</label>
                            <select class="gr-input" wire:model="form.lead_source_id">
                                <option value="">Select…</option>
                                @foreach ($sources as $source)
                                    <option value="{{ $source->id }}">{{ $source->name }}</option>
                                @endforeach
                            </select>
                            @error('lead_source_id')<div class="gr-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div>
                        <label class="gr-label">What they might buy</label>
                        <textarea class="gr-input" wire:model="productsText" placeholder="One per line or comma-separated" style="height:auto;padding:10px 12px;resize:vertical" rows="2"></textarea>
                    </div>
                    @endif
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save">{{ $modalStep === 'visit' ? 'Save visit' : 'Continue' }}</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showDetail && $detail)
        <div class="gr-modal-backdrop" wire:click.self="closeDetail">
            <div class="gr-modal" style="max-width:640px">
                <div class="gr-modal-head">
                    <strong>{{ $detail->company_name }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="closeDetail"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:14px">
                    @if ($detail->hasReceivedSample())
                        <div class="gr-flash" style="margin:0">
                            Sample already given{{ $detail->sample_given_at ? ' on '.$detail->sample_given_at->timezone('Asia/Kolkata')->format('d M Y') : '' }}. They've already received it — this is a return meeting, not a first sample drop.
                        </div>
                    @endif
                    <div class="c360-chip-row">
                        <div class="c360-chip"><span>Contact</span><strong>{{ $detail->contact_name }}{{ $detail->phone ? ' · '.$detail->phone : '' }}</strong></div>
                        <div class="c360-chip"><span>City</span><strong>{{ $detail->city ?: '—' }}</strong></div>
                        <div class="c360-chip"><span>Source</span><strong>{{ $detail->leadSource?->name ?? ($detail->source ?: '—') }}</strong></div>
                        <div class="c360-chip"><span>Met by</span><strong>{{ $detail->metBy?->name ?? '—' }}</strong></div>
                        <div class="c360-chip"><span>Visits</span><strong>{{ $detail->visits_count }}</strong></div>
                        <div class="c360-chip"><span>Stage</span><strong>{{ $detail->status?->value }}</strong></div>
                        @if ($detail->sample_given_at)
                            <div class="c360-chip"><span>Sample</span><strong>Sample has been given</strong></div>
                        @endif
                        <div class="c360-chip"><span>Created</span><strong>{{ $detail->created_at?->timezone('Asia/Kolkata')->format('d M Y') }}</strong></div>
                    </div>
                    <div>
                        <div class="gr-kpi-label">Interest</div>
                        <div style="margin-top:8px">
                            @forelse ($detail->products_discussed ?? [] as $product)
                                <span class="gr-tag">{{ $product }}</span>
                            @empty
                                <span class="gr-quiet">Nothing noted yet.</span>
                            @endforelse
                        </div>
                    </div>
                    @if ($detail->visits->isNotEmpty())
                        <div>
                            <div class="gr-kpi-label">Visit history</div>
                            <div class="gr-table-wrap" style="margin-top:8px">
                                <table class="gr-table">
                                    <thead>
                                        <tr>
                                            <th>When</th>
                                            <th>By</th>
                                            <th>Outcome</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($detail->visits->sortByDesc('id') as $visit)
                                            <tr>
                                                <td>{{ $visit->visit_date?->timezone('Asia/Kolkata')->format('d M Y') }}</td>
                                                <td>{{ $visit->by?->name ?? '—' }}</td>
                                                <td>{{ $visit->outcome?->value ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="closeDetail">Close</button>
                    <button type="button" class="gr-btn" onclick="Livewire.dispatch('open-give-sample', { leadId: {{ $detail->id }} })">Give sample</button>
                    @if ($detail->status === \App\Enums\LeadStatus::OPEN)
                        @can('create', App\Models\Customer::class)
                            <a class="gr-btn primary" href="{{ route('crm.onboarding', $detail) }}">Convert</a>
                        @endcan
                    @endif
                </div>
            </div>
        </div>
    @endif
</section>

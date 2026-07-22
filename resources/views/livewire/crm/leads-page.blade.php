<section class="gr-content leads-page">
    <div class="leads-head">
        <h1 class="gr-heading" style="margin:0">Leads</h1>
        <div class="leads-head-actions">
            <div class="leads-sort-toggle" role="group" aria-label="Sort by date">
                <button
                    type="button"
                    class="leads-sort-btn {{ $isLatest ? 'is-active' : '' }}"
                    wire:click="sortLatest"
                >Latest</button>
                <button
                    type="button"
                    class="leads-sort-btn {{ ! $isLatest ? 'is-active' : '' }}"
                    wire:click="sortOldest"
                >Oldest</button>
            </div>
            @can('create', App\Models\Lead::class)
                <button type="button" class="gr-btn primary" wire:click="openCreate">
                    <i data-lucide="plus"></i> New lead
                </button>
            @endcan
        </div>
    </div>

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
                    'OPEN' => 'circle-dot',
                    'CONVERTING' => 'loader-2',
                    'CONVERTED' => 'badge-check',
                    'DROPPED' => 'x-circle',
                    default => 'layers',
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
    </div>

    <div class="gr-table-wrap leads-table-wrap">
        <table class="gr-table leads-table">
            <thead>
                <tr>
                    <th>Company</th>
                    <th>Contact</th>
                    <th>City</th>
                    <th>Source</th>
                    <th>Interest</th>
                    <th>Met by</th>
                    <th>Visits</th>
                    <th>Stage</th>
                    <th>Created</th>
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
                            @if ($lead->products_discussed)
                                <div class="leads-interest">
                                    @foreach (array_slice($lead->products_discussed, 0, 2) as $product)
                                        <span class="gr-tag">{{ $product }}</span>
                                    @endforeach
                                    @if (count($lead->products_discussed) > 2)
                                        <span class="leads-muted">+{{ count($lead->products_discussed) - 2 }}</span>
                                    @endif
                                </div>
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
                        <td class="leads-muted" style="white-space:nowrap">
                            {{ $lead->created_at?->timezone('Asia/Kolkata')->format('d M Y') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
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
                    <strong>New lead</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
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
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save">Create lead</button>
                </div>
            </div>
        </div>
    @endif
</section>

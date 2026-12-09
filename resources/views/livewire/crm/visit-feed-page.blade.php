<section class="gr-content vf-page">
    <div class="vf-head">
        <div>
            <h1 class="gr-heading" style="margin:0">Visit Feed</h1>
            <p class="gr-subheading" style="margin:6px 0 0">Every visit by the team, newest first. Assign follow-ups straight from here.</p>
        </div>
        @can('create', App\Models\Visit::class)
            <button type="button" class="gr-btn primary vf-log-btn" onclick="Livewire.dispatch('open-log-visit')">
                <i data-lucide="plus"></i> Log visit
            </button>
        @endcan
    </div>
    <x-inv-links :uses="['Field portal visits', 'CRM Customers & Leads']" :feeds="['Follow-ups', 'Visit Reports', 'Pipeline']" />

    @if ($flash || session('visit_flash'))
        <div class="gr-flash">{{ $flash ?: session('visit_flash') }}</div>
    @endif

    <div class="leads-kpi-grid vf-kpi-grid">
        @foreach ($kpis as $kpi)
            @php
                $active = match ($kpi['key']) {
                    'all' => $activeRole === 'all' && $filterPerson === '' && $filterCompany === '' && ! $unassignedOnly,
                    'agents' => $activeRole === 'AGENT',
                    'in_house' => $activeRole === 'IN_HOUSE_SALES',
                    'unassigned' => $unassignedOnly,
                    default => false,
                };
            @endphp
            <button
                type="button"
                class="leads-kpi {{ $active ? 'is-active' : '' }} tone-{{ $kpi['tone'] }}"
                @if ($kpi['key'] === 'all')
                    wire:click="clearFilters"
                @elseif ($kpi['key'] === 'agents')
                    wire:click="setRole('AGENT')"
                @elseif ($kpi['key'] === 'in_house')
                    wire:click="setRole('IN_HOUSE_SALES')"
                @elseif ($kpi['key'] === 'unassigned')
                    wire:click="$toggle('unassignedOnly')"
                @endif
                @if ($kpi['key'] === 'week') style="cursor:default" @endif
            >
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">{{ $kpi['label'] }}</span>
                    <span class="leads-kpi-icon"><i data-lucide="{{ $kpi['icon'] }}"></i></span>
                </div>
                <div class="leads-kpi-value">{{ number_format($kpi['value']) }}</div>
                <div class="leads-kpi-foot">{{ $active && $kpi['key'] !== 'week' ? 'Showing now' : $kpi['foot'] }}</div>
            </button>
        @endforeach
    </div>

    <div class="vf-toolbar">
        <div class="leads-filter-row">
            <button type="button" class="leads-filter-btn {{ $activeRole === 'all' ? 'is-active' : '' }}" wire:click="setRole('all')">All people</button>
            <button type="button" class="leads-filter-btn {{ $activeRole === 'AGENT' ? 'is-active' : '' }}" wire:click="setRole('AGENT')">Field agents</button>
            <button type="button" class="leads-filter-btn {{ $activeRole === 'IN_HOUSE_SALES' ? 'is-active' : '' }}" wire:click="setRole('IN_HOUSE_SALES')">In-house</button>
        </div>
        <div class="leads-search-wrap vf-company-search">
            <i data-lucide="search"></i>
            <input
                type="search"
                class="leads-search"
                list="vf-companies"
                placeholder="Company-wise — search company…"
                wire:model.live.debounce.300ms="filterCompany"
            >
            <datalist id="vf-companies">
                @foreach ($companies as $company)
                    <option value="{{ $company->id }}">{{ $company->name }} ({{ $company->customer_code }})</option>
                    <option value="{{ $company->name }}">{{ $company->name }}</option>
                @endforeach
            </datalist>
        </div>
    </div>

    <div class="vf-filters">
        <div class="vf-filter">
            <label class="gr-label">{{ $activeRole === 'IN_HOUSE_SALES' ? 'In-house agent' : ($activeRole === 'AGENT' ? 'Agent' : 'Person') }}</label>
            <select class="gr-input sm" wire:model.live="filterPerson">
                <option value="">Anyone</option>
                @foreach ($people as $person)
                    <option value="{{ $person->id }}">{{ $person->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="vf-filter">
            <label class="gr-label">Outcome</label>
            <select class="gr-input sm" wire:model.live="filterOutcome">
                <option value="">Any</option>
                @foreach ($outcomes as $outcome)
                    <option value="{{ $outcome->value }}">{{ str_replace('_', ' ', $outcome->value) }}</option>
                @endforeach
            </select>
        </div>
        <div class="vf-filter">
            <label class="gr-label">Type</label>
            <select class="gr-input sm" wire:model.live="filterType">
                <option value="">Any</option>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}">{{ str_replace('_', ' ', $type->value) }}</option>
                @endforeach
            </select>
        </div>
        <div class="vf-filter">
            <label class="gr-label">From</label>
            <input class="gr-input sm" type="date" wire:model.live="filterFrom">
        </div>
        <div class="vf-filter">
            <label class="gr-label">To</label>
            <input class="gr-input sm" type="date" wire:model.live="filterTo">
        </div>
        <div class="vf-filter vf-filter-check">
            <label class="gr-label">&nbsp;</label>
            <label class="vf-check">
                <input type="checkbox" class="gr-check" wire:model.live="unassignedOnly">
                Unassigned only
            </label>
        </div>
        <div class="vf-filter vf-filter-clear">
            <label class="gr-label">&nbsp;</label>
            <button type="button" class="gr-btn" style="height:34px;font-size:11px" wire:click="clearFilters">Clear</button>
        </div>
    </div>

    @if ($filterCompany !== '')
        <div class="vf-company-banner">
            Showing visits for
            <strong>
                @php
                    $companyLabel = $companies->firstWhere('id', (int) $filterCompany)?->name
                        ?? $companies->firstWhere('name', $filterCompany)?->name
                        ?? $filterCompany;
                @endphp
                {{ $companyLabel }}
            </strong>
            <button type="button" class="vf-company-clear" wire:click="$set('filterCompany', '')">Clear company</button>
        </div>
    @endif

    <div class="vf-feed">
        @forelse ($items as $visit)
            @php
                $subject = $visit->customer?->name ?? $visit->lead?->company_name ?? '—';
                $ownerType = $visit->by?->user_type?->value ?? 'USER';
                $roleLabel = match ($visit->by?->user_type) {
                    \App\Enums\UserType::AGENT => 'Field agent',
                    \App\Enums\UserType::IN_HOUSE_SALES => 'In-house',
                    \App\Enums\UserType::SALES_HEAD => 'Sales head',
                    \App\Enums\UserType::ADMIN => 'Admin',
                    default => str_replace('_', ' ', $ownerType),
                };
                $names = collect($visit->products_discussed ?? [])->map(function ($item) use ($productLookup) {
                    return is_numeric($item) ? ($productLookup[(int) $item] ?? '#'.$item) : $item;
                });
                $outcomeTone = match ($visit->outcome) {
                    \App\Enums\VisitOutcome::ORDER_PLACED, \App\Enums\VisitOutcome::INTERESTED => 'active',
                    \App\Enums\VisitOutcome::NOT_INTERESTED => 'blacklist',
                    \App\Enums\VisitOutcome::NEGOTIATING, \App\Enums\VisitOutcome::DEFERRED => 'hold',
                    default => 'all',
                };
            @endphp
            <article class="vf-card" wire:key="visit-{{ $visit->id }}">
                <div class="vf-card-top">
                    <div class="vf-card-who">
                        <span class="gr-avatar">{{ strtoupper(substr($visit->by?->name ?? '?', 0, 2)) }}</span>
                        <div>
                            <div class="vf-card-name-row">
                                <strong>{{ $visit->by?->name ?? 'Unknown' }}</strong>
                                <span class="vf-chip">{{ $roleLabel }}</span>
                                <span class="vf-chip muted">{{ str_replace('_', ' ', $visit->visit_type?->value ?? '') }}</span>
                            </div>
                            <div class="vf-card-company">
                                @if ($visit->customer_id)
                                    <a href="{{ route('crm.customers.show', $visit->customer_id) }}">{{ $subject }}</a>
                                @else
                                    <span>{{ $subject }}</span>
                                    <span class="vf-chip warn">Lead</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="vf-card-right">
                        <span class="cust-status tone-{{ $outcomeTone }}">{{ str_replace('_', ' ', $visit->outcome?->value ?? '') }}</span>
                        <span class="vf-when">{{ $visit->visit_date?->timezone('Asia/Kolkata')->format('d M Y · H:i') }}</span>
                    </div>
                </div>

                <blockquote class="vf-quote">{{ $visit->customer_response }}</blockquote>

                @if ($names->isNotEmpty())
                    <div class="vf-tags">
                        @foreach ($names as $name)
                            <span class="gr-tag">{{ $name }}</span>
                        @endforeach
                    </div>
                @endif

                @if ($visit->next_action || $visit->next_action_date)
                    <div class="vf-next">
                        Next: {{ $visit->next_action ?: 'Follow up' }}
                        @if ($visit->next_action_date)
                            · {{ $visit->next_action_date->format('d M Y') }}
                        @endif
                        @if ($visit->followUpOwner)
                            · {{ $visit->followUpOwner->name }}
                        @endif
                    </div>
                @endif

                @if ($canAssign)
                    <div class="vf-card-actions">
                        <button type="button" class="gr-btn" style="height:30px;font-size:11px" wire:click="openAssign({{ $visit->id }})">Assign follow-up</button>
                    </div>
                @endif
            </article>
        @empty
            <div class="vf-empty">
                <div class="gr-empty-title">No visits match</div>
                <p class="gr-empty-body">Try another agent, in-house person, or company filter — or log a visit.</p>
            </div>
        @endforelse
    </div>

    <x-data-table-pagination :paginator="$items" />
</section>

@if ($assignVisitId)
    <div class="gr-modal-backdrop" wire:click.self="$set('assignVisitId', null)">
        <div class="gr-modal">
            <div class="gr-modal-head">
                <strong>Assign follow-up</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('assignVisitId', null)"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-modal-body" style="display:grid;gap:12px">
                <div>
                    <label class="gr-label">Sales user</label>
                    <select class="gr-input" wire:model="assignForm.follow_up_owner_id">
                        <option value="">Select…</option>
                        @foreach ($assignPeople as $person)
                            <option value="{{ $person->id }}">{{ $person->name }} ({{ $person->user_type?->value }})</option>
                        @endforeach
                    </select>
                    @error('follow_up_owner_id') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="gr-label">Due date</label>
                    <input class="gr-input" type="date" wire:model="assignForm.next_action_date">
                </div>
            </div>
            <div class="gr-modal-foot">
                <button type="button" class="gr-btn" wire:click="$set('assignVisitId', null)">Cancel</button>
                <button type="button" class="gr-btn primary" wire:click="saveAssign">Assign & notify</button>
            </div>
        </div>
    </div>
@endif

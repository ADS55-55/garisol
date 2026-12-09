<section class="gr-content fu-page" x-data="{ dragId: null }">
    <div class="fu-head">
        <div>
            <h1 class="gr-heading" style="margin:0">Follow-ups</h1>
            <p class="gr-subheading" style="margin:6px 0 0">Visit, billing, and onboarding chases — filtered by type and due date.</p>
        </div>
        @can('create', App\Models\Visit::class)
            <button type="button" class="gr-btn primary fu-log-btn" onclick="Livewire.dispatch('open-log-visit')">
                <i data-lucide="plus"></i> Log visit
            </button>
        @endcan
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="leads-kpi-grid fu-kpi-grid">
        @foreach ($dueKpis as $kpi)
            <button
                type="button"
                class="leads-kpi {{ $dueFilter === $kpi['key'] ? 'is-active' : '' }} tone-{{ $kpi['tone'] }}"
                wire:click="setDueFilter('{{ $kpi['key'] }}')"
            >
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">{{ $kpi['label'] }}</span>
                    <span class="leads-kpi-icon"><i data-lucide="{{ $kpi['icon'] }}"></i></span>
                </div>
                <div class="leads-kpi-value">{{ number_format($kpi['value']) }}</div>
                <div class="leads-kpi-foot">{{ $dueFilter === $kpi['key'] ? 'Showing now' : $kpi['foot'] }}</div>
            </button>
        @endforeach
    </div>

    <div class="fu-toolbar">
        <div class="leads-filter-row">
            @foreach ($typeOptions as $option)
                <button
                    type="button"
                    class="leads-filter-btn {{ $type === $option['value'] ? 'is-active' : '' }}"
                    wire:click="setType('{{ $option['value'] === '' ? 'all' : $option['value'] }}')"
                    title="{{ $option['hint'] }}"
                >
                    {{ $option['label'] }}
                    <strong style="margin-left:6px;opacity:.8">{{ $counts[$option['value']] ?? 0 }}</strong>
                </button>
            @endforeach
        </div>
        <div class="leads-search-wrap">
            <i data-lucide="search"></i>
            <input
                type="search"
                class="leads-search"
                placeholder="Search company or action…"
                wire:model.live.debounce.250ms="search"
            >
        </div>
    </div>

    <div class="fu-people-bar">
        <div class="leads-filter-row">
            <button type="button" class="leads-filter-btn {{ $activeRole === 'all' ? 'is-active' : '' }}" wire:click="setRole('all')">All people</button>
            <button type="button" class="leads-filter-btn {{ $activeRole === 'AGENT' ? 'is-active' : '' }}" wire:click="setRole('AGENT')">Field agents</button>
            <button type="button" class="leads-filter-btn {{ $activeRole === 'IN_HOUSE_SALES' ? 'is-active' : '' }}" wire:click="setRole('IN_HOUSE_SALES')">In-house</button>
        </div>
        <div class="fu-person-select">
            <label class="gr-label">{{ $activeRole === 'IN_HOUSE_SALES' ? 'In-house agent' : ($activeRole === 'AGENT' ? 'Agent' : 'Person') }}</label>
            <select class="gr-input sm" wire:model.live="filterPerson">
                <option value="">Anyone</option>
                @foreach ($people as $person)
                    <option value="{{ $person->id }}">{{ $person->name }}</option>
                @endforeach
            </select>
        </div>
        @if ($activeRole !== 'all' || $filterPerson !== '')
            <button type="button" class="gr-btn" style="height:34px;font-size:11px;align-self:end" wire:click="clearPeopleFilters">Clear people</button>
        @endif
    </div>

    <x-inv-links :uses="['Visit Feed', 'Approvals', 'ACCTS billing']" :feeds="['Field portal follow-ups', 'Notifications']" />
    <div class="crm-board">
        @foreach (['overdue' => 'Overdue', 'today' => 'Today', 'week' => 'This week', 'later' => 'Later'] as $key => $label)
            @php
                $bucket = $rows->filter(function ($visit) use ($key, $today) {
                    $due = $visit->next_action_date?->copy()->startOfDay();
                    return match ($key) {
                        'overdue' => $due && $due->lt($today),
                        'today' => $due && $due->equalTo($today),
                        'week' => $due && $due->gt($today) && $due->lte($today->copy()->addDays(7)),
                        default => ! $due || $due->gt($today->copy()->addDays(7)),
                    };
                });
            @endphp
            <div class="inv-col" @dragover.prevent @drop.prevent="if (dragId && '{{ $key }}' !== 'overdue') { $wire.place(dragId, '{{ $key }}'); dragId = null }">
                <div class="inv-col-h">{{ $label }}<span>{{ $bucket->count() }}</span></div>
                @foreach ($bucket as $visit)
                    <article class="inv-scard {{ $key === 'overdue' ? 'is-overdue' : '' }}" draggable="true" @dragstart="dragId = {{ $visit->id }}" wire:key="fu-card-{{ $visit->id }}">
                        <div class="p">{{ $visit->customer?->name ?? $visit->lead?->company_name ?? '—' }}</div>
                        <div class="m">{{ $visit->next_action ?: 'Follow up' }}</div>
                        <div class="ft">
                            <span class="gr-avatar" style="width:22px;height:22px;font-size:10px">{{ strtoupper(substr($visit->followUpOwner?->name ?? $visit->by?->name ?? '?', 0, 2)) }}</span>
                            <span class="gr-pill">{{ $visit->follow_up_type?->label() ?? 'Visit' }}</span>
                            <span class="gr-quiet">{{ $visit->next_action_date?->format('d M') }}</span>
                        </div>
                        <div class="ft">
                            @if ($visit->follow_up_type?->value === 'ONBOARDING' && $visit->lead_id)
                                <a class="gr-btn" href="{{ route('crm.onboarding', $visit->lead_id) }}">Continue</a>
                            @endif
                            @if ($isSalesHead)
                                <button type="button" class="gr-btn" wire:click="openReassign({{ $visit->id }})">Reassign</button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endforeach
    </div>
    <div class="fu-table-wrap" style="margin-top:16px">
        <table class="fu-table">
            <thead>
                <tr>
                    <th>Company</th>
                    <th>Type</th>
                    <th>Next action</th>
                    <th>Due</th>
                    <th>Agent</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $visit)
                    @php
                        $subject = $visit->customer?->name ?? $visit->lead?->company_name ?? '—';
                        $city = $visit->customer?->city ?? $visit->lead?->city;
                        $due = $visit->next_action_date?->startOfDay();
                        $status = 'Upcoming';
                        $statusClass = 'upcoming';
                        if ($due && $due->lt($today)) {
                            $status = 'Overdue';
                            $statusClass = 'overdue';
                        } elseif ($due && $due->equalTo($today)) {
                            $status = 'Due today';
                            $statusClass = 'today';
                        } elseif ($due && $due->lte($today->copy()->addDays(7))) {
                            $status = 'Due soon';
                            $statusClass = 'soon';
                        }
                        $fuType = $visit->follow_up_type;
                        $returnBadge = null;
                        $response = (string) ($visit->customer_response ?? '');
                        if (str_contains($response, 'NEW_CUSTOMER SENT_BACK')) {
                            $returnBadge = 'Sent back';
                        } elseif (str_contains($response, 'NEW_CUSTOMER REJECTED')) {
                            $returnBadge = 'Rejected';
                        }
                    @endphp
                    <tr wire:key="fu-row-{{ $visit->id }}">
                        <td>
                            <div class="fu-company">{{ $subject }}</div>
                            @if ($city)
                                <div class="fu-meta">{{ $city }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="fu-type fu-type--{{ strtolower($fuType?->value ?? 'visit') }}">
                                {{ $fuType?->label() ?? 'Visit' }}
                            </span>
                            @if ($returnBadge)
                                <span class="fu-return {{ $returnBadge === 'Rejected' ? 'is-rejected' : 'is-sent-back' }}" style="margin-left:6px">{{ $returnBadge }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="fu-action">{{ $visit->next_action ?: 'Follow up' }}</div>
                        </td>
                        <td>
                            <span class="fu-due">{{ $visit->next_action_date?->format('d M Y') ?? '—' }}</span>
                        </td>
                        <td>
                            <span class="fu-agent">{{ $visit->followUpOwner?->name ?? $visit->by?->name ?? '—' }}</span>
                        </td>
                        <td>
                            <span class="fu-status fu-status--{{ $statusClass }}">{{ $status }}</span>
                        </td>
                        <td class="fu-actions">
                            @if ($visit->follow_up_type?->value === 'ONBOARDING' && $visit->lead_id)
                                <a
                                    href="{{ \App\Support\Navigation::isPortalUser(auth()->user()) ? route('portal.onboarding', $visit->lead_id) : route('crm.onboarding', $visit->lead_id) }}"
                                    class="gr-btn primary"
                                    style="height:30px;font-size:11px"
                                    wire:navigate
                                >{{ $returnBadge ? 'Resume' : 'Continue' }}</a>
                            @else
                                <button
                                    type="button"
                                    class="gr-btn"
                                    style="height:30px;font-size:11px"
                                    onclick="Livewire.dispatch('open-log-visit', { parentVisitId: {{ $visit->id }} })"
                                >Complete</button>
                            @endif
                            @if ($isSalesHead)
                                <button type="button" class="gr-btn" style="height:30px;font-size:11px" wire:click="openReassign({{ $visit->id }})">Reassign</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="fu-empty">
                            No follow-ups in this view.
                            @if ($type === 'BILLING')
                                Billing follow-ups will appear here when payment chases are logged.
                            @elseif ($type === 'ONBOARDING')
                                Onboarding follow-ups appear when an agent pauses KYC, or when approval is sent back / rejected.
                            @elseif ($type === 'VISIT')
                                Visit follow-ups appear when a prospect is marked Negotiating.
                            @elseif ($dueFilter === 'overdue')
                                Nothing overdue right now.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

@if ($reassignVisitId)
    <div class="gr-modal-backdrop" wire:click.self="$set('reassignVisitId', null)">
        <div class="gr-modal">
            <div class="gr-modal-head">
                <strong>Reassign owner</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('reassignVisitId', null)"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-modal-body">
                <label class="gr-label">Sales user</label>
                <select class="gr-input" wire:model="reassignOwnerId">
                    @foreach ($salesUsers as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="gr-modal-foot">
                <button type="button" class="gr-btn" wire:click="$set('reassignVisitId', null)">Cancel</button>
                <button type="button" class="gr-btn primary" wire:click="saveReassign">Save</button>
            </div>
        </div>
    </div>
@endif
</section>

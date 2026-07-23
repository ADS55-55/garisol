<section class="gr-content fu-page">
    <div class="fu-head">
        <div>
            <h1 class="gr-heading">Follow-ups</h1>
            <p class="gr-subheading">Visit, billing, and onboarding chases — filtered by type, sorted by due date.</p>
        </div>
        @can('create', App\Models\Visit::class)
            <button type="button" class="gr-btn primary" onclick="Livewire.dispatch('open-log-visit')">Log visit</button>
        @endcan
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="fu-filters">
        @foreach ($typeOptions as $option)
            <a
                href="{{ route('crm.followups', array_filter(['type' => $option['value'] ?: null])) }}"
                class="fu-chip {{ $type === $option['value'] ? 'is-active' : '' }} fu-chip--{{ strtolower($option['value'] ?: 'all') }}"
                wire:navigate
                title="{{ $option['hint'] }}"
            >
                <span>{{ $option['label'] }}</span>
                <strong>{{ $counts[$option['value']] ?? 0 }}</strong>
            </a>
        @endforeach
        <div class="fu-search">
            <i data-lucide="search"></i>
            <input class="gr-input" type="search" wire:model.live.debounce.250ms="search" placeholder="Search company or action…">
        </div>
    </div>

    <div class="fu-table-wrap">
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
                        $type = $visit->follow_up_type;
                    @endphp
                    <tr wire:key="fu-row-{{ $visit->id }}">
                        <td>
                            <div class="fu-company">{{ $subject }}</div>
                            @if ($city)
                                <div class="fu-meta">{{ $city }}</div>
                            @endif
                        </td>
                        <td>
                            @php
                                $returnBadge = null;
                                $response = (string) ($visit->customer_response ?? '');
                                if (str_contains($response, 'NEW_CUSTOMER SENT_BACK')) {
                                    $returnBadge = 'Sent back';
                                } elseif (str_contains($response, 'NEW_CUSTOMER REJECTED')) {
                                    $returnBadge = 'Rejected';
                                }
                            @endphp
                            <span class="fu-type fu-type--{{ strtolower($type?->value ?? 'visit') }}">
                                {{ $type?->label() ?? 'Visit' }}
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
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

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

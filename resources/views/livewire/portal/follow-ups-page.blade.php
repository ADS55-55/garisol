<section class="portal-pad">
    <div class="portal-fu-head">
        <div>
            <h1 class="gr-heading" style="font-size:22px;margin:0">Follow-ups</h1>
            <p class="gr-muted" style="margin:6px 0 0;font-size:12px">Your open chases — visit, billing, and onboarding.</p>
        </div>
    </div>

    @if (session('portal_flash'))
        <div class="gr-flash portal-toast--inline" style="margin-bottom:12px">{{ session('portal_flash') }}</div>
    @endif

    <div class="portal-fu-chips">
        @foreach ($typeOptions as $option)
            <a
                href="{{ route('portal.followups', array_filter(['type' => $option['value'] ?: null])) }}"
                class="portal-fu-chip {{ $type === $option['value'] ? 'is-active' : '' }}"
                wire:navigate
            >
                <span>{{ $option['label'] }}</span>
                <strong>{{ $counts[$option['value']] ?? 0 }}</strong>
            </a>
        @endforeach
    </div>

    <div class="portal-list">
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
                $samplePending = ($visit->lead_id && ! empty($pendingSampleKeys['lead'][(int) $visit->lead_id]))
                    || ($visit->customer_id && ! empty($pendingSampleKeys['customer'][(int) $visit->customer_id]));
                $sampleGiven = ! $samplePending && (
                    ($visit->lead_id && ! empty($givenSampleKeys['lead'][(int) $visit->lead_id]))
                    || ($visit->customer_id && ! empty($givenSampleKeys['customer'][(int) $visit->customer_id]))
                );
                $continueUrl = null;
                if ($fuType === \App\Enums\FollowUpType::ONBOARDING && $visit->lead_id) {
                    $continueUrl = route('portal.onboarding', $visit->lead_id);
                } elseif ($fuType === \App\Enums\FollowUpType::VISIT && $visit->lead_id) {
                    $continueUrl = route('portal.meet.visit', $visit->lead_id);
                } elseif ($visit->customer_id) {
                    $continueUrl = route('portal.customers.show', $visit->customer_id);
                }
            @endphp
            <article class="portal-fu-card {{ $returnBadge ? 'is-returned' : '' }}" wire:key="pfu-{{ $visit->id }}">
                <div class="portal-fu-card-top">
                    <span class="fu-type fu-type--{{ strtolower($fuType?->value ?? 'visit') }}">{{ $fuType?->label() ?? 'Visit' }}</span>
                    @if ($returnBadge)
                        <span class="fu-return {{ $returnBadge === 'Rejected' ? 'is-rejected' : 'is-sent-back' }}">{{ $returnBadge }}</span>
                    @endif
                    <span class="portal-fu-pills">
                        @if ($samplePending)
                            <span class="fu-status fu-status--sample">Sample pending</span>
                        @elseif ($sampleGiven)
                            <span class="fu-status fu-status--given">Sample given</span>
                        @endif
                        <span class="fu-status fu-status--{{ $statusClass }}">{{ $status }}</span>
                    </span>
                </div>
                <div class="portal-fu-company">{{ $subject }}</div>
                @if ($city)
                    <div class="gr-muted" style="font-size:12px;margin-top:2px">{{ $city }}</div>
                @endif
                <div class="portal-fu-action">{{ $visit->next_action ?: 'Follow up' }}</div>
                <div class="portal-fu-card-foot">
                    <span class="gr-quiet" style="font-size:11px">Due {{ $visit->next_action_date?->format('d M Y') ?? '—' }}</span>
                    @if ($continueUrl)
                        <a href="{{ $continueUrl }}" class="gr-btn primary" style="height:32px;font-size:11px" wire:navigate>{{ $returnBadge ? 'Resume' : 'Continue' }}</a>
                    @else
                        <button
                            type="button"
                            class="gr-btn"
                            style="height:32px;font-size:11px"
                            onclick="Livewire.dispatch('open-log-visit', { parentVisitId: {{ $visit->id }} })"
                        >Log visit</button>
                    @endif
                </div>
            </article>
        @empty
            <div class="gr-empty">
                <div class="gr-empty-icon"><i data-lucide="bell-ring"></i></div>
                <div class="gr-empty-title">No follow-ups here</div>
                <p class="gr-empty-body">
                    @if ($type === 'ONBOARDING')
                        Onboarding follow-ups appear when you pause KYC, or when approval is sent back / rejected.
                    @elseif ($type === 'VISIT')
                        Visit follow-ups appear when a prospect is Negotiating.
                    @elseif ($type === 'BILLING')
                        Billing follow-ups appear when payment chases are logged.
                    @else
                        When you save a follow-up from a visit or onboarding, it shows up here.
                    @endif
                </p>
            </div>
        @endforelse
    </div>

    @if ($commitments->isNotEmpty())
        <div class="gr-kpi-label" style="margin:16px 0 8px">Payment commitments</div>
        @foreach ($commitments as $commitment)
            <div class="portal-row">
                <div>
                    <b>{{ $commitment->customer?->name }}</b>
                    <div class="gr-quiet">{{ format_inr($commitment->amount) }} · {{ $commitment->mode }} · follow up {{ $commitment->follow_up_on?->format('d M') }}</div>
                </div>
            </div>
        @endforeach
    @endif
</section>

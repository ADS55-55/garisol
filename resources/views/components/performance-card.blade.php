@props([
    'card',
    'showRank' => true,
])

@php
    $isAgent = ! empty($card['is_agent']);
    $bookedBar = max((float) ($card['billed_actual'] ?? 0), (float) ($card['collected_actual'] ?? 0), 1);
    $billedPct = min(100, round(((float) ($card['billed_actual'] ?? 0) / $bookedBar) * 100));
    $collectedPctBar = min(100, round(((float) ($card['collected_actual'] ?? 0) / $bookedBar) * 100));
@endphp

<article class="gr-card perf-card">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:12px">
        <div class="gr-row" style="gap:10px">
            @if ($showRank && ! empty($card['rank']))
                <span class="perf-rank">#{{ $card['rank'] }}</span>
            @endif
            <span class="gr-avatar" style="width:40px;height:40px">{{ strtoupper(substr($card['name'], 0, 2)) }}</span>
            <div>
                <strong>{{ $card['name'] }}</strong>
                <div class="gr-muted" style="font-size:11px">
                    @if ($isAgent)
                        {{ $card['agency_name'] ?: 'Agent' }} · book {{ $card['book_size'] }}
                    @else
                        In-house · {{ $card['territory'] ?: '—' }}
                    @endif
                </div>
            </div>
        </div>
        <span class="gr-pill {{ $isAgent ? 'info' : '' }}">{{ $isAgent ? 'AGENT' : 'IN-HOUSE' }}</span>
    </div>

    @if (! $isAgent && ! empty($card['has_target']))
        <div class="portal-rings" style="margin-bottom:14px">
            <div class="portal-ring">
                <svg viewBox="0 0 36 36" class="portal-ring-svg">
                    <path d="M18 2.5a15.5 15.5 0 1 1 0 31 15.5 15.5 0 1 1 0-31" fill="none" stroke="var(--sunken)" stroke-width="3"/>
                    <path d="M18 2.5a15.5 15.5 0 1 1 0 31 15.5 15.5 0 1 1 0-31" fill="none"
                          stroke="{{ !empty($card['booked_over']) ? 'var(--gold)' : 'var(--green)' }}" stroke-width="3"
                          stroke-dasharray="{{ $card['booked_ring_pct'] }}, 100" stroke-linecap="round"/>
                </svg>
                <div class="portal-ring-label">
                    <strong class="{{ !empty($card['booked_over']) ? 'perf-gold' : '' }}">{{ $card['booked_pct'] }}%</strong>
                    <span>Booked</span>
                </div>
            </div>
            <div class="portal-ring">
                <svg viewBox="0 0 36 36" class="portal-ring-svg">
                    <path d="M18 2.5a15.5 15.5 0 1 1 0 31 15.5 15.5 0 1 1 0-31" fill="none" stroke="var(--sunken)" stroke-width="3"/>
                    <path d="M18 2.5a15.5 15.5 0 1 1 0 31 15.5 15.5 0 1 1 0-31" fill="none"
                          stroke="{{ !empty($card['collected_over']) ? 'var(--gold)' : 'var(--info)' }}" stroke-width="3"
                          stroke-dasharray="{{ $card['collected_ring_pct'] }}, 100" stroke-linecap="round"/>
                </svg>
                <div class="portal-ring-label">
                    <strong class="{{ !empty($card['collected_over']) ? 'perf-gold' : '' }}">{{ $card['collected_pct'] }}%</strong>
                    <span>Collected</span>
                </div>
            </div>
        </div>

        <div class="perf-metrics">
            <div>
                <div class="gr-kpi-label">Booked</div>
                <div class="gr-mono" style="font-size:13px">{{ format_inr($card['booked_actual']) }}</div>
                <div class="gr-quiet" style="font-size:10px">tgt {{ format_inr($card['booked_target']) }} · gap {{ format_inr($card['booked_gap']) }}</div>
                <div class="gr-quiet" style="font-size:10px">{{ format_inr($card['booked_run_rate_needed']) }}/day · {{ $card['working_days_remaining'] }} wd left</div>
            </div>
            <div>
                <div class="gr-kpi-label">Collected</div>
                <div class="gr-mono" style="font-size:13px">{{ format_inr($card['collected_actual']) }}</div>
                <div class="gr-quiet" style="font-size:10px">tgt {{ format_inr($card['collected_target']) }} · gap {{ format_inr($card['collected_gap']) }}</div>
                <div class="gr-quiet" style="font-size:10px">{{ format_inr($card['collected_run_rate_needed']) }}/day · {{ $card['working_days_remaining'] }} wd left</div>
            </div>
        </div>
    @else
        <div class="perf-metrics" style="margin-bottom:12px">
            <div>
                <div class="gr-kpi-label">Booked</div>
                <div class="gr-mono" style="font-size:13px">{{ format_inr($card['booked_actual']) }}</div>
            </div>
            <div>
                <div class="gr-kpi-label">Collected</div>
                <div class="gr-mono" style="font-size:13px">{{ format_inr($card['collected_actual']) }}</div>
            </div>
            @if ($isAgent)
                <div>
                    <div class="gr-kpi-label">Customers</div>
                    <div class="gr-mono" style="font-size:13px">{{ $card['book_size'] }}</div>
                </div>
            @endif
        </div>
        @if (! $isAgent)
            <p class="gr-muted" style="font-size:12px;margin:0 0 12px">No target set for this month.</p>
        @endif
    @endif

    <div style="margin:12px 0 8px">
        <div class="gr-between" style="font-size:10px;margin-bottom:4px">
            <span class="gr-kpi-label" style="margin:0">Billed vs collected</span>
            <span class="gr-quiet">{{ format_inr($card['billed_actual'] ?? 0) }} / {{ format_inr($card['collected_actual']) }}</span>
        </div>
        <div class="perf-dual-bar">
            <span class="billed" style="width:{{ $billedPct }}%"></span>
            <span class="collected" style="width:{{ $collectedPctBar }}%"></span>
        </div>
    </div>

    <div class="perf-stats">
        <div><span class="gr-kpi-label">Visits</span><strong>{{ $card['visits_logged'] }}</strong></div>
        <div><span class="gr-kpi-label">Orders</span><strong>{{ $card['orders_converted'] }}</strong></div>
        <div><span class="gr-kpi-label">New cust</span><strong>{{ $card['new_customers'] }}</strong></div>
        <div><span class="gr-kpi-label">Conv</span><strong>{{ $card['conversion_rate'] }}%</strong></div>
    </div>

    @if (! empty($card['sparkline']))
        <div style="margin-top:12px;height:56px">
            <x-chart
                :id="'spark-'.$card['user_id'].'-'.$card['month'].'-'.$card['year']"
                type="line"
                :labels="$card['sparkline']['labels']"
                :datasets="[
                    ['label' => 'Booked', 'data' => $card['sparkline']['booked'], 'borderColor' => '#1f7a4c', 'backgroundColor' => 'transparent'],
                    ['label' => 'Collected', 'data' => $card['sparkline']['collected'], 'borderColor' => '#4a90d9', 'backgroundColor' => 'transparent'],
                ]"
                height="56"
            />
        </div>
    @endif
</article>

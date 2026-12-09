<section class="portal-pad">
    <h1 class="gr-heading" style="font-size:22px">Targets</h1>
    <p class="gr-subheading">{{ \Illuminate\Support\Carbon::create($target['year'], $target['month'], 1)->format('F Y') }}</p>

    @if ($target['has_target'])
        <div class="gr-card" style="margin-bottom:14px">
            <div class="portal-rings">
                <div class="portal-ring">
                    <svg viewBox="0 0 36 36" class="portal-ring-svg">
                        <path d="M18 2.5a15.5 15.5 0 1 1 0 31 15.5 15.5 0 1 1 0-31" fill="none" stroke="var(--sunken)" stroke-width="3"/>
                        <path d="M18 2.5a15.5 15.5 0 1 1 0 31 15.5 15.5 0 1 1 0-31" fill="none"
                              stroke="{{ !empty($target['booked_over']) ? 'var(--gold)' : 'var(--green)' }}" stroke-width="3"
                              stroke-dasharray="{{ $target['booked_ring_pct'] }}, 100" stroke-linecap="round"/>
                    </svg>
                    <div class="portal-ring-label">
                        <strong class="{{ !empty($target['booked_over']) ? 'perf-gold' : '' }}">{{ $target['booked_pct'] }}%</strong>
                        <span>Booked</span>
                    </div>
                </div>
                <div class="portal-ring">
                    <svg viewBox="0 0 36 36" class="portal-ring-svg">
                        <path d="M18 2.5a15.5 15.5 0 1 1 0 31 15.5 15.5 0 1 1 0-31" fill="none" stroke="var(--sunken)" stroke-width="3"/>
                        <path d="M18 2.5a15.5 15.5 0 1 1 0 31 15.5 15.5 0 1 1 0-31" fill="none"
                              stroke="{{ !empty($target['collected_over']) ? 'var(--gold)' : 'var(--info)' }}" stroke-width="3"
                              stroke-dasharray="{{ $target['collected_ring_pct'] }}, 100" stroke-linecap="round"/>
                    </svg>
                    <div class="portal-ring-label">
                        <strong class="{{ !empty($target['collected_over']) ? 'perf-gold' : '' }}">{{ $target['collected_pct'] }}%</strong>
                        <span>Collected</span>
                    </div>
                </div>
            </div>
            <div style="margin-top:14px;font-size:13px">
                <div class="gr-between"><span>Booked</span><span class="gr-mono">{{ format_inr($target['booked_actual']) }} / {{ format_inr($target['booked_target']) }}</span></div>
                <div class="gr-between" style="margin-top:6px"><span>Collected</span><span class="gr-mono">{{ format_inr($target['collected_actual']) }} / {{ format_inr($target['collected_target']) }}</span></div>
                <div class="gr-between" style="margin-top:6px"><span>Gap</span><span class="gr-mono">{{ format_inr($target['booked_gap']) }} · {{ format_inr($target['collected_gap']) }}</span></div>
            </div>
            <div class="gr-flash" style="margin-top:14px;margin-bottom:0">
                Run-rate needed: <strong>{{ format_inr($target['booked_run_rate_needed']) }}/day</strong> booked ·
                <strong>{{ format_inr($target['collected_run_rate_needed']) }}/day</strong> collected
                ({{ $target['working_days_remaining'] }} working days left, Mon–Sat)
            </div>
        </div>
    @else
        <div class="gr-card gr-muted">No monthly target assigned yet. Ask Admin to set booked + collected targets.</div>
        <div class="gr-card" style="margin-top:12px">
            <div class="gr-kpi-label">Month-to-date actuals</div>
            <div style="margin-top:10px">Booked {{ format_inr($target['booked_actual']) }}</div>
            <div>Collected {{ format_inr($target['collected_actual']) }}</div>
        </div>
    @endif

    <article class="gr-card" style="margin-top:14px">
        <div class="gr-kpi-label" style="margin-bottom:8px">By customer · this month</div>
        @forelse ($customers as $row)
            <div class="portal-row">
                <div style="font-weight:600">{{ $row['name'] }}</div>
                <div class="gr-quiet">Billed {{ format_inr($row['billed']) }} · Collected {{ format_inr($row['collected']) }}</div>
            </div>
        @empty
            <p class="gr-muted" style="margin:0">No billing or collection this month.</p>
        @endforelse
    </article>

    <article class="gr-card" style="margin-top:14px">
        <div class="gr-kpi-label" style="margin-bottom:8px">Month on month</div>
        @foreach ($history['labels'] as $i => $label)
            <div class="gr-between" style="padding:4px 0">
                <span>{{ $label }}</span>
                <span class="gr-mono">{{ format_inr($history['booked'][$i] ?? 0) }} booked · {{ format_inr($history['collected'][$i] ?? 0) }} collected</span>
            </div>
        @endforeach
    </article>
</section>

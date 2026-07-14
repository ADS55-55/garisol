<section class="portal-pad">
    <h1 class="gr-heading" style="font-size:26px;margin-bottom:4px">Hi, {{ $firstName }}</h1>
    <p class="gr-subheading" style="margin-bottom:16px">{{ now()->format('l, d M') }} · scoped to your book</p>

    <div class="portal-quick">
        <button type="button" class="portal-qa" onclick="Livewire.dispatch('open-log-visit')"><i data-lucide="map-pin"></i>Log visit</button>
        <a href="{{ route('crm.onboarding') }}" class="portal-qa"><i data-lucide="user-plus"></i>New lead</a>
        <a href="{{ route('portal.orders.create') }}" class="portal-qa"><i data-lucide="file-plus"></i>New order</a>
    </div>

    @if ($isInHouse && $target)
        <article class="gr-card" style="margin-bottom:14px">
            <div class="gr-kpi-label" style="margin-bottom:10px">This month · targets</div>
            @if ($target['has_target'])
                <div class="portal-rings">
                    <div class="portal-ring">
                        <svg viewBox="0 0 36 36" class="portal-ring-svg">
                            <path d="M18 2.5a15.5 15.5 0 1 1 0 31 15.5 15.5 0 1 1 0-31" fill="none" stroke="var(--sunken)" stroke-width="3"/>
                            <path d="M18 2.5a15.5 15.5 0 1 1 0 31 15.5 15.5 0 1 1 0-31" fill="none"
                                  stroke="{{ !empty($target['booked_over']) ? 'var(--gold)' : 'var(--green)' }}" stroke-width="3"
                                  stroke-dasharray="{{ $target['booked_ring_pct'] ?? min(100, $target['booked_pct']) }}, 100" stroke-linecap="round"/>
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
                                  stroke-dasharray="{{ $target['collected_ring_pct'] ?? min(100, $target['collected_pct']) }}, 100" stroke-linecap="round"/>
                        </svg>
                        <div class="portal-ring-label">
                            <strong class="{{ !empty($target['collected_over']) ? 'perf-gold' : '' }}">{{ $target['collected_pct'] }}%</strong>
                            <span>Collected</span>
                        </div>
                    </div>
                </div>
                <div style="font-size:12px;margin-top:12px" class="gr-muted">
                    Booked {{ format_inr($target['booked_actual']) }} / {{ format_inr($target['booked_target']) }}
                    · Collected {{ format_inr($target['collected_actual']) }} / {{ format_inr($target['collected_target']) }}
                </div>
                <div class="gr-flash" style="margin-top:12px;margin-bottom:0">
                    {{ format_inr($target['booked_run_rate_needed']) }}/day booked needed ·
                    {{ format_inr($target['collected_run_rate_needed']) }}/day collected needed
                    ({{ $target['working_days_remaining'] ?? $target['days_remaining'] }} working days left)
                </div>
            @else
                <p class="gr-muted" style="font-size:13px;margin:0">No target set for this month yet. Actuals: booked {{ format_inr($target['booked_actual']) }}, collected {{ format_inr($target['collected_actual']) }}.</p>
            @endif
            <a href="{{ route('portal.targets') }}" class="gr-btn" style="margin-top:12px;height:28px">Open targets</a>
        </article>
    @endif

    <article class="gr-card" style="margin-bottom:14px">
        <div class="gr-between" style="margin-bottom:10px">
            <div class="gr-kpi-label">Today's follow-ups</div>
            <a href="{{ route('portal.visits') }}" class="gr-btn" style="height:28px">All</a>
        </div>
        @forelse ($todayFollowUps as $visit)
            <div class="portal-row">
                <div>
                    <div style="font-weight:600">{{ $visit->customer?->name ?? $visit->lead?->company_name }}</div>
                    <div class="gr-muted" style="font-size:12px">{{ $visit->next_action ?: 'Follow up' }}</div>
                </div>
                <span class="gr-pill {{ $visit->next_action_date && $visit->next_action_date->lt(now()->startOfDay()) ? 'danger' : 'warn' }}">
                    {{ $visit->next_action_date?->format('d M') }}
                </span>
            </div>
        @empty
            <p class="gr-muted" style="font-size:13px;margin:0">Nothing due today.</p>
        @endforelse
    </article>

    <article class="gr-card" style="margin-bottom:14px">
        <div class="gr-kpi-label" style="margin-bottom:10px">My approval requests</div>
        @forelse ($myApprovals as $req)
            <div class="portal-row">
                <div>
                    <div style="font-weight:600">{{ $req->type->value }}</div>
                    <div class="gr-muted" style="font-size:12px">{{ $req->created_at?->diffForHumans() }}</div>
                </div>
                <span class="gr-pill {{ in_array($req->status->value, ['REJECTED','SENT_BACK'], true) ? 'danger' : (str_starts_with($req->status->value, 'PENDING') ? 'warn' : '') }}">{{ $req->status->value }}</span>
            </div>
        @empty
            <p class="gr-muted" style="font-size:13px;margin:0">No requests yet.</p>
        @endforelse
    </article>

    <article class="gr-card">
        <div class="gr-between" style="margin-bottom:10px">
            <div class="gr-kpi-label">Notifications</div>
            <a href="{{ route('portal.notifications') }}" class="gr-btn" style="height:28px">All</a>
        </div>
        @forelse ($notifications as $n)
            @php $data = $n->data; $url = \App\Support\NotificationLinks::url($data); @endphp
            <a href="{{ $url ?: route('portal.notifications') }}" class="portal-row" style="text-decoration:none;color:inherit">
                <div>
                    <div style="font-weight:600;font-size:13px">{{ $data['title'] ?? 'Update' }}</div>
                    <div class="gr-muted" style="font-size:12px">{{ \Illuminate\Support\Str::limit($data['message'] ?? '', 80) }}</div>
                </div>
                <span class="gr-quiet" style="font-size:10px;white-space:nowrap">{{ $n->created_at?->diffForHumans() }}</span>
            </a>
        @empty
            <p class="gr-muted" style="font-size:13px;margin:0">Inbox clear.</p>
        @endforelse
    </article>
</section>

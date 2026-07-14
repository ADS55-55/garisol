<section class="portal-pad">
    <div class="gr-between" style="margin-bottom:12px">
        <h1 class="gr-heading" style="font-size:22px;margin:0">Visits</h1>
        <button type="button" class="gr-btn primary" onclick="Livewire.dispatch('open-log-visit')">Log visit</button>
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    @if ($pinned->isNotEmpty())
        <div class="gr-kpi-label" style="margin-bottom:8px">Follow-ups assigned to me</div>
        <div class="portal-list" style="margin-bottom:18px">
            @foreach ($pinned as $visit)
                <div class="gr-card {{ $visit->next_action_date && $visit->next_action_date->lt(now()->startOfDay()) ? 'escalated' : '' }}">
                    <div class="gr-between">
                        <strong>{{ $visit->customer?->name ?? $visit->lead?->company_name }}</strong>
                        <span class="gr-pill {{ $visit->next_action_date && $visit->next_action_date->lt(now()->startOfDay()) ? 'danger' : 'warn' }}">
                            {{ $visit->next_action_date?->format('d M') }}
                        </span>
                    </div>
                    <div class="gr-muted" style="font-size:12px;margin-top:6px">{{ $visit->next_action ?: 'Follow up' }}</div>
                    <button type="button" class="gr-btn" style="height:28px;margin-top:8px"
                            onclick="Livewire.dispatch('open-log-visit', { {{ $visit->customer_id ? 'customerId: '.$visit->customer_id : 'leadId: '.$visit->lead_id }}, parentVisitId: {{ $visit->id }} })">
                        Complete
                    </button>
                </div>
            @endforeach
        </div>
    @endif

    <div class="gr-kpi-label" style="margin-bottom:8px">My feed</div>
    <div class="portal-list">
        @forelse ($feed as $visit)
            <div class="gr-card">
                <div class="gr-between">
                    <strong>{{ $visit->customer?->name ?? $visit->lead?->company_name }}</strong>
                    <span class="gr-quiet" style="font-size:11px">{{ $visit->visit_date?->diffForHumans() }}</span>
                </div>
                <div style="font-size:13px;margin-top:6px">{{ \Illuminate\Support\Str::limit($visit->customer_response, 120) }}</div>
                <div class="gr-row" style="margin-top:8px">
                    <span class="gr-pill">{{ $visit->outcome?->value }}</span>
                    <span class="gr-pill info">{{ $visit->visit_type?->value }}</span>
                </div>
            </div>
        @empty
            <div class="gr-card gr-muted">No visits yet.</div>
        @endforelse
    </div>
    <x-data-table-pagination :paginator="$feed" />
</section>

<section class="portal-pad">
    @if (session('portal_flash'))
        <div class="gr-flash">{{ session('portal_flash') }}</div>
    @endif
    <p class="gr-quiet" style="margin:0">{{ now()->timezone('Asia/Kolkata')->format('l, j M') }}</p>
    <h1 class="gr-heading" style="font-size:26px;margin:4px 0">Good {{ now()->timezone('Asia/Kolkata')->hour < 12 ? 'morning' : (now()->timezone('Asia/Kolkata')->hour < 17 ? 'afternoon' : 'evening') }}, {{ $firstName }}</h1>
    <p class="gr-subheading" style="margin:0 0 14px">{{ $roleLabel }}@if ($manager) · reports to {{ $manager }}@endif</p>

    <div class="portal-exist-actions" style="margin-bottom:14px">
        <a href="{{ route('portal.meet-new') }}" class="portal-exist-action" wire:navigate>
            <span class="portal-exist-action-icon"><i data-lucide="user-plus"></i></span>
            <span class="portal-exist-action-text"><strong>New lead</strong><small>Someone not on the books yet</small></span>
        </a>
        <a href="{{ route('portal.customers') }}" class="portal-exist-action" wire:navigate>
            <span class="portal-exist-action-icon"><i data-lucide="building-2"></i></span>
            <span class="portal-exist-action-text"><strong>Existing customer</strong><small>Order, collect, or check in</small></span>
        </a>
        @can('create', App\Models\SalesOrder::class)
            <a href="{{ route('portal.orders.create') }}" class="portal-exist-action" wire:navigate>
                <span class="portal-exist-action-icon"><i data-lucide="file-plus"></i></span>
                <span class="portal-exist-action-text"><strong>New order</strong><small>Effective rates and live credit</small></span>
            </a>
        @endcan
    </div>

    @if ($isInHouse && $target && $target['has_target'])
        <article class="gr-card" style="margin-bottom:14px">
            <div class="gr-between" style="margin-bottom:8px">
                <div class="gr-kpi-label">Target · {{ now()->format('F') }}</div>
                <span class="gr-quiet">{{ $target['days_remaining'] }} days left</span>
            </div>
            <div>Booked <b>{{ format_inr($target['booked_actual']) }}</b> / {{ format_inr($target['booked_target']) }} · {{ $target['booked_pct'] }}%</div>
            <div class="gr-quiet">Need {{ format_inr($target['booked_run_rate_needed']) }} a day</div>
            <div style="margin-top:8px">Collected <b>{{ format_inr($target['collected_actual']) }}</b> / {{ format_inr($target['collected_target']) }} · {{ $target['collected_pct'] }}%</div>
            <div class="gr-quiet">Need {{ format_inr($target['collected_run_rate_needed']) }} a day</div>
        </article>
    @elseif (! $isInHouse)
        <article class="gr-card" style="margin-bottom:14px"><p class="gr-muted" style="margin:0">Agents are not given a monthly target.</p></article>
    @endif

    <article class="gr-card" style="margin-bottom:14px">
        <div class="gr-kpi-label" style="margin-bottom:8px">Visit reports</div>
        @forelse ($reports as $report)
            <div class="portal-row">
                <div>
                    <div style="font-weight:600">{{ $report->visit?->customer?->name ?? $report->visit?->lead?->company_name }}</div>
                    <div class="gr-quiet">Due {{ $report->deadline_at?->timezone('Asia/Kolkata')->format('d M H:i') }} · {{ $report->countdownLabel() }}</div>
                </div>
                <span class="gr-pill {{ in_array($report->status, ['overdue', 'dead']) ? 'danger' : 'warn' }}">{{ $report->statusLabel() }}</span>
            </div>
        @empty
            <p class="gr-muted" style="margin:0">No report is waiting.</p>
        @endforelse
    </article>

    <article class="gr-card" style="margin-bottom:14px">
        <div class="gr-kpi-label" style="margin-bottom:8px">Onboarding</div>
        @forelse ($onboarding as $row)
            <div class="portal-row">
                <div>
                    <div style="font-weight:600">{{ $row['name'] }}</div>
                    @if ($row['reason'])<div class="gr-quiet">{{ $row['reason'] }}</div>@endif
                </div>
                <span class="gr-pill {{ $row['status'] === 'Rejected' ? 'danger' : ($row['status'] === 'Approved' ? '' : 'warn') }}">{{ $row['status'] }}</span>
            </div>
        @empty
            <p class="gr-muted" style="margin:0">No onboarding sent yet.</p>
        @endforelse
    </article>

    <article class="gr-card" style="margin-bottom:14px">
        <div class="gr-kpi-label" style="margin-bottom:8px">Recent visits</div>
        @forelse ($recentVisits as $visit)
            <div class="portal-row">
                <div>
                    <div style="font-weight:600">{{ $visit->customer?->name ?? $visit->lead?->company_name }}</div>
                    <div class="gr-quiet">{{ $visit->visit_date?->timezone('Asia/Kolkata')->format('d M H:i') }} · {{ str_replace('_', ' ', $visit->outcome?->value ?? '') }}</div>
                </div>
                <span class="gr-pill">Logged</span>
            </div>
        @empty
            <p class="gr-muted" style="margin:0">No visits yet.</p>
        @endforelse
    </article>

    <article class="gr-card" style="margin-bottom:14px">
        <div class="gr-between" style="margin-bottom:8px">
            <div class="gr-kpi-label">Follow-ups</div>
            <a href="{{ route('portal.followups') }}" class="gr-btn">All</a>
        </div>
        @forelse ($followUps as $visit)
            <div class="portal-row">
                <div>
                    <div style="font-weight:600">{{ $visit->customer?->name ?? $visit->lead?->company_name }}</div>
                    <div class="gr-quiet">{{ $visit->next_action ?: 'Follow up' }}</div>
                </div>
                <span class="gr-pill {{ $visit->next_action_date && $visit->next_action_date->lt(now()->startOfDay()) ? 'danger' : 'warn' }}">{{ $visit->next_action_date?->format('d M') }}</span>
            </div>
        @empty
            <p class="gr-muted" style="margin:0">Nothing waiting.</p>
        @endforelse
    </article>

    <article class="gr-card">
        <div class="gr-between" style="margin-bottom:8px">
            <div class="gr-kpi-label">Notifications</div>
            <a href="{{ route('portal.notifications') }}" class="gr-btn">All</a>
        </div>
        @forelse ($notifications as $note)
            <div class="portal-row">
                <div>
                    <div style="font-weight:600">{{ $note->data['title'] ?? 'Update' }}</div>
                    <div class="gr-quiet">{{ $note->data['message'] ?? $note->data['body'] ?? '' }}</div>
                </div>
            </div>
        @empty
            <p class="gr-muted" style="margin:0">You're up to date.</p>
        @endforelse
    </article>
</section>

<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Visit Reports</h1>
            <p class="gr-subheading">The window is {{ $hours }} hours from the visit, with a reminder {{ $reminder }} hours before it closes. A late or reopened report keeps that original deadline.</p>
        </div>
    </div>
    <x-inv-links :uses="['Visits', 'CTRL Settings']" :feeds="['Follow-ups', 'Team performance']" />
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif
    <div class="inv-kpis">
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Open</div><div class="gr-kpi-value">{{ $counts['open'] }}</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Overdue</div><div class="gr-kpi-value">{{ $counts['overdue'] }}</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Dead</div><div class="gr-kpi-value">{{ $counts['dead'] }}</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Submitted late</div><div class="gr-kpi-value">{{ $counts['late'] }}</div></div>
    </div>
    <div class="inv-toolbar">
        <div class="inv-seg">
            <button type="button" class="{{ $status === '' ? 'on' : '' }}" wire:click="$set('status', '')">All</button>
            <button type="button" class="{{ $status === 'open' ? 'on' : '' }}" wire:click="$set('status', 'open')">Open</button>
            <button type="button" class="{{ $status === 'overdue' ? 'on' : '' }}" wire:click="$set('status', 'overdue')">Overdue</button>
            <button type="button" class="{{ $status === 'dead' ? 'on' : '' }}" wire:click="$set('status', 'dead')">Dead</button>
            <button type="button" class="{{ $status === 'submitted_late' ? 'on' : '' }}" wire:click="$set('status', 'submitted_late')">Submitted late</button>
        </div>
        <select class="gr-input" style="width:auto" wire:model.live="person">
            <option value="">All people</option>
            @foreach ($people as $user)
                <option value="{{ $user->id }}">{{ $user->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead><tr><th>Visit</th><th>Salesperson</th><th>Customer / lead</th><th>Deadline</th><th>Status</th><th>History</th><th></th></tr></thead>
            <tbody>
                @forelse ($rows as $report)
                    <tr>
                        <td>{{ $report->visit?->visit_date?->timezone('Asia/Kolkata')->format('d M H:i') }}</td>
                        <td>{{ $report->visit?->by?->name }}</td>
                        <td><b>{{ $report->visit?->customer?->name ?? $report->visit?->lead?->company_name }}</b></td>
                        <td>{{ $report->deadline_at?->timezone('Asia/Kolkata')->format('d M H:i') }}</td>
                        <td><span class="gr-pill {{ in_array($report->status, ['overdue', 'dead', 'submitted_late']) ? 'warn' : '' }}">{{ $report->statusLabel() }}</span></td>
                        <td class="gr-muted">{{ $report->events->pluck('event')->join(' · ') }}</td>
                        <td>
                            @if ($canOverride && in_array($report->status, ['dead', 'overdue']))
                                <button type="button" class="gr-btn sm" wire:click="$set('overrideId', {{ $report->id }})">Reopen</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="gr-muted">No visit reports in this view.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($overrideId)
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <strong>Reopen report</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('overrideId', null)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body">
                <p>The original deadline stays. This records your reason and the time.</p>
                <label class="gr-label">Reason</label>
                <textarea class="gr-input" rows="3" wire:model="overrideReason"></textarea>
                @error('overrideReason') <div class="gr-error">{{ $message }}</div> @enderror
            </div>
            <div class="inv-drawer-foot"><button type="button" class="gr-btn primary" style="margin-left:auto" wire:click="reopen">Reopen</button></div>
        </aside>
    @endif
</section>

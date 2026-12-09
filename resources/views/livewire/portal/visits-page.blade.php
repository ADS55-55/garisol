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
                    @if ($visit->report)
                        <span class="gr-pill {{ in_array($visit->report->status, ['overdue', 'dead']) ? 'danger' : '' }}">{{ $visit->report->statusLabel() }} · {{ $visit->report->countdownLabel() }}</span>
                    @endif
                </div>
                @if ($visit->report && in_array($visit->report->status, ['open', 'overdue']))
                    <button type="button" class="gr-btn" style="height:28px;margin-top:8px" wire:click="openReport({{ $visit->report->id }})">File report</button>
                @endif
                @foreach ($visit->report?->documents ?? [] as $document)
                    <a class="gr-quiet" href="{{ route('files.documents', $document) }}">{{ $document->original_name ?: $document->label }}</a>
                @endforeach
            </div>
        @empty
            <div class="gr-card gr-muted">No visits yet.</div>
        @endforelse
    </div>
    <x-data-table-pagination :paginator="$feed" />

    @if ($reportId)
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <strong>Visit report</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('reportId', null)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body">
                <label class="gr-label">What happened</label>
                <textarea class="gr-input" rows="4" wire:model="summary"></textarea>
                <label class="gr-label">Late reason</label>
                <input class="gr-input" wire:model="lateReason" placeholder="Required only after the deadline">
                <label class="gr-label">Images or documents</label>
                <input type="file" class="gr-input" wire:model="files" multiple>
            </div>
            <div class="inv-drawer-foot"><button type="button" class="gr-btn primary" style="margin-left:auto" wire:click="submitReport">Submit</button></div>
        </aside>
    @endif
</section>

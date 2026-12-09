<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Exits & Attrition</h1>
            <p>Completing an exit turns the login off and moves customers, leads, follow-ups and open samples to the person you choose. The record stays.</p>
        </div>
    </div>
    <x-inv-links :uses="['Employees', 'Users', 'CRM', 'Inventory']" :feeds="['Deactivate login', 'Reassign ownership', 'Payroll']" />
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif
    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead><tr><th>Employee</th><th>Department</th><th>Resigned</th><th>Last day</th><th>Reason</th><th>Handover</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($exits as $exit)
                    <tr>
                        <td><b>{{ $exit->employee?->name }}</b></td>
                        <td>{{ $exit->employee?->department?->name ?? '—' }}</td>
                        <td>{{ $exit->resignation_date?->format('d M Y') }}</td>
                        <td>{{ ($exit->actual_last_day ?? $exit->proposed_last_day)?->format('d M Y') }}</td>
                        <td>{{ $exit->attrition_category ?: $exit->exit_type }}</td>
                        <td>{{ $exit->handover_note ?: 'Pending' }}</td>
                        <td><span class="gr-pill">{{ str_replace('_', ' ', $exit->status) }}</span></td>
                        <td>
                            @if ($exit->status !== 'exited' && ! $exit->ack_requested_at)
                                <button type="button" class="gr-btn sm" wire:click="sendAck({{ $exit->id }})">Send for acknowledgement</button>
                            @elseif ($exit->acknowledged_at)
                                <span class="gr-pill">Acknowledged</span>
                            @elseif ($exit->ack_requested_at)
                                <span class="gr-pill warn">Waiting</span>
                            @endif
                            @if ($exit->status === 'notice_period')<button type="button" class="gr-btn sm" wire:click="$set('completeId', {{ $exit->id }})">Complete</button>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="gr-muted">No exits. Start one from the employee record.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($byReason->isNotEmpty())
        <div class="cmd-section">By reason</div>
        @foreach ($byReason as $reason => $count)
            <x-cmd-bar :label="$reason" :value="$count" :max="max(1, $byReason->max())" :text="(string) $count" />
        @endforeach
    @endif

    @if ($completeId)
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <strong>Complete exit</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('completeId', null)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body">
                <p>If this person owns customers, leads or follow-ups, pick the new owner. Their login is then disabled.</p>
                <label class="gr-label">New owner</label>
                <select class="gr-input" wire:model="newOwnerId">
                    <option value="">No sales ownership</option>
                    @foreach ($owners as $owner)
                        <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="inv-drawer-foot"><button type="button" class="gr-btn primary" style="margin-left:auto" wire:click="complete">Complete exit</button></div>
        </aside>
    @endif
</section>

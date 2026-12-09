<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Scheduled reports</h1>
            <p>Reports sent on a timer. Email uses the mail settings. WhatsApp stays failed until a template is approved.</p>
        </div>
        <button type="button" class="gr-btn primary" wire:click="open">New schedule</button>
    </div>
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif
    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead><tr><th>Report</th><th>Frequency</th><th>Channels</th><th>Format</th><th>Next run</th><th>Last run</th><th></th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    @php $last = $row->runs->sortByDesc('id')->first(); $title = $reports->firstWhere('key', $row->report_key)['title'] ?? $row->report_key; @endphp
                    <tr>
                        <td><b>{{ $title }}</b></td>
                        <td>{{ ucfirst($row->frequency) }} · {{ $row->run_time }}</td>
                        <td>{{ implode(', ', $row->channels ?: []) }}</td>
                        <td>{{ strtoupper($row->format) }}</td>
                        <td>{{ $row->active ? $row->next_run_at?->timezone('Asia/Kolkata')->format('d M H:i') : 'Paused' }}</td>
                        <td>{{ $last ? 'Email '.$last->email_status.' · WhatsApp '.$last->whatsapp_status : '—' }}</td>
                        <td style="white-space:nowrap">
                            <button type="button" class="gr-btn sm" wire:click="open({{ $row->id }})">Edit</button>
                            <button type="button" class="gr-btn sm" wire:click="toggle({{ $row->id }})">{{ $row->active ? 'Pause' : 'Resume' }}</button>
                            <button type="button" class="gr-btn sm" wire:click="test({{ $row->id }})">Send a test</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="gr-muted">No schedules yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($drawer)
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <strong>{{ $editing ? 'Edit schedule' : 'New schedule' }}</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('drawer', false)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body">
                <div class="inv-form">
                    <div><label class="gr-label">Report</label><select class="gr-input" wire:model="reportKey">@foreach ($reports as $report)<option value="{{ $report['key'] }}">{{ $report['title'] }}</option>@endforeach</select></div>
                    <div><label class="gr-label">Period</label><select class="gr-input" wire:model="period"><option value="yesterday">Yesterday</option><option value="last_week">Last week</option><option value="last_month">Last month</option><option value="this_month">This month</option></select></div>
                    <div><label class="gr-label">Frequency</label><select class="gr-input" wire:model="frequency"><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option></select></div>
                    <div><label class="gr-label">Time (IST)</label><input class="gr-input" wire:model="runTime"></div>
                    <div><label class="gr-label">Format</label><select class="gr-input" wire:model="format"><option value="pdf">PDF</option><option value="excel">Excel</option></select></div>
                    <div><label class="gr-label">Extra emails</label><input class="gr-input" wire:model="extraEmails"></div>
                    <div><label class="gr-label">WhatsApp numbers</label><input class="gr-input" wire:model="whatsappNumbers"></div>
                    <div><label><input type="checkbox" wire:model="email"> Email</label> <label><input type="checkbox" wire:model="whatsapp"> WhatsApp</label></div>
                </div>
                <div class="gr-flash">WhatsApp needs an approved message template. Until it is approved, WhatsApp fails and email still goes out. “Last week” is recalculated every time the report is sent.</div>
            </div>
            <div class="inv-drawer-foot"><button type="button" class="gr-btn primary" style="margin-left:auto" wire:click="save">Save schedule</button></div>
        </aside>
    @endif
</section>

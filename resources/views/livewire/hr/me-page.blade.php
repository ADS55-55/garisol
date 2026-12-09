<section class="gr-content">
    <div class="inv-seg" style="margin-bottom:14px">
        @foreach (['home' => 'Home', 'leave' => 'Leave', 'payslips' => 'Payslips', 'me' => 'Me'] as $key => $label)
            <button type="button" class="{{ $tab === $key ? 'on' : '' }}" wire:click="$set('tab', '{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif

    @if ($tab === 'home')
        <h1>Hi, {{ explode(' ', $employee->name)[0] }}</h1>
        <p class="gr-quiet">{{ $employee->designation?->name ?? 'Employee' }} · {{ $employee->department?->name ?? '—' }} · {{ $employee->employee_code }}</p>
        <div class="cmd-grid">
            <div class="gr-card"><h3>Today</h3><p>{{ $today?->check_in ? 'Checked in '.$today->check_in : 'Not checked in' }}</p><span class="gr-pill">{{ $today->status ?? '—' }}</span></div>
            <div class="gr-card"><h3>This month</h3><p>Present {{ $present }} · Leave {{ $leaveDays }} · Late {{ $late }}</p></div>
            <div class="gr-card" style="grid-column:1/-1">
                <h3>My attendance</h3>
                @foreach ($days as $day)
                    <div class="cmd-row"><div style="flex:1"><b>{{ $day['date'] }}</b><small>{{ $day['in'] }} – {{ $day['out'] }} @if ($day['late'])· {{ $day['late'] }}@endif</small></div><span class="gr-pill">{{ $day['status'] }}</span></div>
                @endforeach
            </div>
            @if ($notices->isNotEmpty())
                <div class="gr-card" style="grid-column:1/-1"><h3>Notices</h3>@foreach ($notices as $note)<div><b>{{ $note->data['title'] ?? 'Update' }}</b><div class="gr-quiet">{{ $note->data['message'] ?? '' }}</div></div>@endforeach</div>
            @endif
            <div class="gr-card"><h3>Leave balance</h3>@foreach ($types as $balance)<div>{{ $balance->type?->name }} <b>{{ $balance->left() }}</b> left</div>@endforeach</div>
        </div>
    @elseif ($tab === 'leave')
        <div class="gr-card" style="margin-bottom:14px">
            <h3>Apply for leave</h3>
            <div class="inv-form">
                <div><label class="gr-label">Type</label><select class="gr-input" wire:model="typeId"><option value="">Select</option>@foreach ($types as $balance)<option value="{{ $balance->leave_type_id }}">{{ $balance->type?->name }} ({{ $balance->left() }} left)</option>@endforeach</select></div>
                <div><label class="gr-label">From</label><input type="date" class="gr-input" wire:model="from"></div>
                <div><label class="gr-label">To</label><input type="date" class="gr-input" wire:model="to"></div>
                <div><label class="gr-label">Reason</label><input class="gr-input" wire:model="reason"></div>
                <div><label class="gr-label">Attachment</label><input type="file" class="gr-input" wire:model="attachment"><div class="gr-quiet">Sick leave needs a file after 2 days.</div></div>
                <div style="align-self:end"><button type="button" class="gr-btn primary" wire:click="apply">Submit request</button></div>
            </div>
        </div>
        @foreach ($requests as $request)
            <div class="cmd-row"><div style="flex:1"><b>{{ $request->type?->name }}</b><small>{{ $request->from_date?->format('d M') }} – {{ $request->to_date?->format('d M') }} · {{ $request->days }} days @foreach ($request->documents as $document) · <a href="{{ route('files.documents', $document) }}">{{ $document->original_name ?: 'Attachment' }}</a>@endforeach</small></div>@if ($request->status === 'pending')<button type="button" class="gr-btn sm" wire:click="cancel({{ $request->id }})">Cancel</button>@endif<span class="gr-pill">{{ $request->status }}</span></div>
        @endforeach
    @elseif ($tab === 'payslips')
        <h1>Payslips</h1>
        <p class="gr-quiet">Only your published months.</p>
        @forelse ($payslips as $line)
            <div class="gr-card" style="margin-bottom:8px;display:flex;justify-content:space-between;align-items:center"><div><b>{{ \Illuminate\Support\Carbon::create($line->run->year, $line->run->month, 1)->format('F Y') }}</b><div class="gr-quiet">Net {{ format_inr($line->net) }}</div></div><a class="gr-btn sm" href="{{ route('me.payslips', $line) }}">Download PDF</a></div>
        @empty
            <div class="gr-card">No payslip has been published for you yet.</div>
        @endforelse
    @else
        <h1>My profile</h1>
        <div class="inv-form">
            <div><label class="gr-label">Phone</label><input class="gr-input" wire:model="phone"></div>
            <div><label class="gr-label">Address</label><textarea class="gr-input" rows="2" wire:model="address"></textarea></div>
            <div><label class="gr-label">Emergency contact</label><input class="gr-input" wire:model="emergencyName"></div>
            <div><label class="gr-label">Emergency phone</label><input class="gr-input" wire:model="emergencyPhone"></div>
            <div><label class="gr-label">Bank</label><input class="gr-input" value="HR only" disabled></div>
        </div>
        <button type="button" class="gr-btn primary" style="margin-top:10px" wire:click="saveProfile">Save changes</button>
        @if ($exit)
            <div class="cmd-section">Exit</div>
            <div class="gr-card">
                <p>{{ ucfirst($exit->exit_type) }} · resigned {{ $exit->resignation_date?->format('d M Y') }} · last day {{ ($exit->actual_last_day ?? $exit->proposed_last_day)?->format('d M Y') }} · notice {{ $exit->notice_days }} days</p>
                @if ($exit->acknowledged_at)
                    <span class="gr-pill">Acknowledged {{ $exit->acknowledged_at->timezone('Asia/Kolkata')->format('d M H:i') }}</span>
                @elseif ($exit->ack_requested_at)
                    <button type="button" class="gr-btn primary" wire:click="acknowledgeExit({{ $exit->id }})">Acknowledge</button>
                @else
                    <p class="gr-quiet">HR has not sent this for acknowledgement yet.</p>
                @endif
            </div>
        @endif
        <div class="cmd-section">HR documents</div>
        @foreach ($documents as $document)
            <div class="cmd-row">
                <div style="flex:1"><b>{{ $document->title }}</b><small>{{ $document->category }}</small></div>
                @if ($document->acks->isNotEmpty())
                    <span class="gr-pill">Acknowledged</span>
                @else
                    <button type="button" class="gr-btn sm" wire:click="acknowledge({{ $document->id }})">Acknowledge</button>
                @endif
            </div>
        @endforeach
    @endif
</section>

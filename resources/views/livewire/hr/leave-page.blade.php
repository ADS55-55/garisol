<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Leave</h1>
            <p>Requests go to the approval queue. A final approval marks attendance as leave and reduces the balance.</p>
        </div>
    </div>
    <x-inv-links :uses="['Employee portal', 'Leave types', 'Holidays']" :feeds="['Approvals', 'Attendance', 'Payroll']" />
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif

    <div class="gr-card" style="margin-bottom:14px">
        <h3>Leave on behalf</h3>
        <div class="inv-form">
            <div><label class="gr-label">Employee</label><select class="gr-input" wire:model="employeeId"><option value="">Select</option>@foreach ($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }}</option>@endforeach</select></div>
            <div><label class="gr-label">Type</label><select class="gr-input" wire:model="typeId"><option value="">Select</option>@foreach ($types as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach</select></div>
            <div><label class="gr-label">From</label><input type="date" class="gr-input" wire:model="from"></div>
            <div><label class="gr-label">To</label><input type="date" class="gr-input" wire:model="to"></div>
            <div><label class="gr-label">Reason</label><input class="gr-input" wire:model="reason"></div>
            <div style="align-self:end"><button type="button" class="gr-btn primary" wire:click="submit">Submit</button></div>
        </div>
    </div>

    <div class="inv-seg" style="margin-bottom:12px">
        @foreach (['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $key => $label)
            <button type="button" class="{{ $status === $key ? 'on' : '' }}" wire:click="$set('status', '{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>
    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th class="num">Days</th><th>Reason</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($requests as $request)
                    <tr>
                        <td><b>{{ $request->employee?->name }}</b></td>
                        <td>{{ $request->type?->name }}</td>
                        <td>{{ $request->from_date?->format('d M') }} – {{ $request->to_date?->format('d M') }}</td>
                        <td class="num">{{ $request->days }}</td>
                        <td>{{ $request->reason }}</td>
                        <td><span class="gr-pill">{{ $request->status }}</span></td>
                        <td style="text-align:right">
                            @if ($request->approval_id)
                                <a class="gr-btn sm" href="{{ route('command.approvals.show', $request->approval_id) }}">Open in Approvals</a>
                            @endif
                            @if (in_array($request->status, ['pending', 'approved']))
                                <button type="button" class="gr-btn sm" wire:click="cancel({{ $request->id }})">Cancel</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="gr-muted">No leave requests.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="cmd-section">Balances · {{ now()->year }}</div>
    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead><tr><th>Employee</th><th>Type</th><th class="num">Entitled</th><th class="num">Used</th><th class="num">Left</th></tr></thead>
            <tbody>
                @foreach ($balances as $rows)
                    @foreach ($rows as $balance)
                        <tr>
                            <td>{{ $balance->employee?->name }}</td>
                            <td>{{ $balance->type?->name }}</td>
                            <td class="num">{{ $balance->entitled }}</td>
                            <td class="num">{{ $balance->used }}</td>
                            <td class="num"><b>{{ $balance->left() }}</b></td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</section>

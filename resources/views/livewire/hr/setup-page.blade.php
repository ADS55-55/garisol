<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>HR Setup</h1>
            <p>Leave types, holidays and the shift. Holidays reduce the working days used by target run-rate.</p>
        </div>
        <button type="button" class="gr-btn primary" wire:click="saveRules">Save rules</button>
    </div>
    <x-inv-links :uses="['Departments and branches']" :feeds="['Attendance', 'Leave', 'Payroll', 'Targets']" />
    <div class="cmd-grid">
        <div class="gr-card">
            <h3>Leave types</h3>
            <table class="gr-table"><thead><tr><th>Type</th><th class="num">Days / year</th><th>Accrual</th><th>Carry</th></tr></thead>
                <tbody>@foreach ($types as $type)<tr><td>{{ $type->name }}</td><td class="num">{{ $type->days_per_year }}</td><td>{{ $type->accrual }}</td><td>{{ $type->carry_forward_max ?: 'No' }}</td></tr>@endforeach</tbody>
            </table>
        </div>
        <div class="gr-card">
            <h3>Holidays</h3>
            <div class="inv-form" style="margin-bottom:10px">
                <div><input type="date" class="gr-input" wire:model="holidayDate"></div>
                <div><input class="gr-input" wire:model="holidayName" placeholder="Name"></div>
                <div><button type="button" class="gr-btn sm" wire:click="addHoliday">Add</button></div>
            </div>
            @foreach ($holidays as $holiday)
                <div class="cmd-row" style="padding:6px 0"><b>{{ $holiday->holiday_date->format('d M Y') }}</b> {{ $holiday->name }}</div>
            @endforeach
        </div>
        <div class="gr-card">
            <h3>Attendance rules</h3>
            <div class="inv-form">
                <div><label class="gr-label">Shift start</label><input class="gr-input" wire:model="shiftStart"></div>
                <div><label class="gr-label">Shift end</label><input class="gr-input" wire:model="shiftEnd"></div>
                <div><label class="gr-label">Late after (minutes)</label><input type="number" class="gr-input" wire:model="lateAfter"></div>
            </div>
            <p class="gr-quiet">Week off is Sunday. Leave goes to Approvals: reporting manager, then HR.</p>
        </div>
    </div>
</section>

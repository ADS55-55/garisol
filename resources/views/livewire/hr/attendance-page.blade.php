<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Attendance</h1>
            <p>Click a day to correct it. A reason is required and the change is written to the audit log. Approved leave fills L on its own.</p>
        </div>
        <div class="inv-actions">
            <select class="gr-input sm" style="width:auto" wire:model.live="month">
                @for ($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}">{{ \Illuminate\Support\Carbon::create(null, $m, 1)->format('M') }}</option>
                @endfor
            </select>
            <select class="gr-input sm" style="width:auto" wire:model.live="year">
                @for ($y = now()->year - 1; $y <= now()->year + 1; $y++)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endfor
            </select>
        </div>
    </div>
    <x-inv-links :uses="['Employees', 'Leave', 'Holidays']" :feeds="['Payroll', 'Dashboard', 'Targets']" />
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif
    <div class="legend" style="display:flex;gap:10px;margin-bottom:10px;font-size:12px">
        @foreach (['P' => 'Present', 'A' => 'Absent', 'H' => 'Half', 'L' => 'Leave', 'LT' => 'Late', 'W' => 'Week off'] as $code => $label)
            <span><b class="hr-cell {{ $code }}">{{ $code }}</b> {{ $label }}</span>
        @endforeach
    </div>
    <div style="overflow:auto">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    @foreach ($days as $day)
                        <th style="text-align:center">{{ $day }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($employees as $employee)
                    @php $mine = $marks[$employee->id] ?? collect(); @endphp
                    <tr>
                        <td><b>{{ $employee->name }}</b></td>
                        @foreach ($days as $day)
                            @php
                                $date = $start->copy()->day($day)->toDateString();
                                $mark = $mine->first(fn ($row) => $row->attendance_date->toDateString() === $date);
                                $code = $mark->status ?? ($start->copy()->day($day)->isSunday() ? 'W' : '');
                            @endphp
                            <td style="text-align:center">
                                <button type="button" class="hr-cell {{ $code }}" wire:click="edit({{ $employee->id }}, '{{ $date }}')">{{ $code ?: '·' }}</button>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($employeeId)
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;max-height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <strong>Correct attendance · {{ $date }}</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('employeeId', null)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body">
                <div class="inv-form">
                    <div><label class="gr-label">Status</label>
                        <select class="gr-input" wire:model="status">
                            @foreach (['P' => 'Present', 'A' => 'Absent', 'H' => 'Half day', 'L' => 'Leave', 'LT' => 'Late', 'HO' => 'Holiday', 'W' => 'Week off'] as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label class="gr-label">In</label><input class="gr-input" wire:model="checkIn" placeholder="09:30"></div>
                    <div><label class="gr-label">Out</label><input class="gr-input" wire:model="checkOut" placeholder="18:30"></div>
                    <div><label class="gr-label">Reason</label><textarea class="gr-input" rows="3" wire:model="reason"></textarea>@error('reason')<div class="gr-quiet">{{ $message }}</div>@enderror</div>
                </div>
            </div>
            <div class="inv-drawer-foot"><button type="button" class="gr-btn primary" style="margin-left:auto" wire:click="save">Save correction</button></div>
        </aside>
    @endif
</section>

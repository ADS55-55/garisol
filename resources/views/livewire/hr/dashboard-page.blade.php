<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>HR Dashboard</h1>
            <p>People, attendance, leave and payroll for {{ now()->format('F Y') }}.</p>
        </div>
    </div>
    <x-inv-links :uses="['Employees', 'Attendance', 'Leave', 'Payroll', 'Exits']" :feeds="['Approvals', 'Reports']" />

    <div class="inv-kpis">
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Active employees</div><div class="gr-kpi-value">{{ $activeCount }}</div><div class="gr-quiet">{{ $joined }} joined · {{ $notice }} on notice</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Present today</div><div class="gr-kpi-value">{{ $present }}</div><div class="gr-quiet">of {{ $activeCount }}</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">On leave today</div><div class="gr-kpi-value">{{ $onLeave }}</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Absent / late</div><div class="gr-kpi-value">{{ $absent }}</div><div class="gr-quiet">{{ $late }} late</div></div>
        <a class="gr-card inv-kpi" href="{{ route('hr.leave') }}"><div class="gr-kpi-label">Pending leave</div><div class="gr-kpi-value">{{ $pendingLeave }}</div></a>
        @can('hr.salary.view')
            <a class="gr-card inv-kpi" href="{{ route('hr.payroll') }}"><div class="gr-kpi-label">Payslips</div><div class="gr-kpi-value" style="font-size:18px">{{ $payslipLabel }}</div></a>
        @else
            <div class="gr-card inv-kpi"><div class="gr-kpi-label">Payslips</div><div class="gr-kpi-value" style="font-size:18px">{{ $payslipLabel }}</div></div>
        @endcan
    </div>

    <div class="cmd-grid">
        <div class="gr-card">
            <h3>Headcount by department</h3>
            @forelse ($byDept as $row)
                <x-cmd-bar :label="$row['name']" :value="$row['count']" :max="$deptMax" :text="(string) $row['count']" :href="route('hr.employees')" />
            @empty
                <p class="gr-quiet">No employees yet.</p>
            @endforelse
        </div>
        <div class="gr-card">
            <h3>Attendance this month</h3>
            <x-cmd-bar label="Present" :value="$monthPresent" max="100" :text="$monthPresent.'%'" :href="route('hr.attendance')" />
            <x-cmd-bar label="Leave" :value="$monthLeave" max="100" :text="$monthLeave.'%'" :href="route('hr.leave')" />
            <x-cmd-bar label="Absent" :value="$monthAbsent" max="100" :text="$monthAbsent.'%'" :href="route('hr.attendance')" />
        </div>
        <div class="gr-card">
            <h3>Joiners, exits and attrition · FY</h3>
            <x-cmd-bar label="Exits" :value="$exitsFy" :max="max(1, $exitsFy)" :text="(string) $exitsFy" :href="route('hr.exits')" />
            <x-cmd-bar label="On notice" :value="$notice" :max="max(1, $notice)" :text="(string) $notice" :href="route('hr.exits')" />
            <p class="gr-quiet" style="margin-top:8px">Attrition FY to date: <b>{{ $attrition }}%</b></p>
        </div>
    </div>
</section>

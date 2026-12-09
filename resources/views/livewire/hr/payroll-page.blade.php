<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Payroll & Payslips</h1>
            <p>Paid days come from attendance. Unmarked months use the working-day calendar. PF is 12% of wages up to ₹15,000. ESI applies when it is switched on and gross is within ₹21,000.</p>
        </div>
        <div class="inv-actions">
            <select class="gr-input sm" style="width:auto" wire:model.live="month">@for ($m = 1; $m <= 12; $m++)<option value="{{ $m }}">{{ \Illuminate\Support\Carbon::create(null, $m, 1)->format('M') }}</option>@endfor</select>
            <select class="gr-input sm" style="width:auto" wire:model.live="year">@for ($y = now()->year - 1; $y <= now()->year; $y++)<option value="{{ $y }}">{{ $y }}</option>@endfor</select>
            <button type="button" class="gr-btn" wire:click="build">Calculate</button>
            @if ($run && $run->status !== 'published')
                <button type="button" class="gr-btn primary" wire:click="publish">Publish</button>
            @endif
        </div>
    </div>
    <x-inv-links :uses="['Employees', 'Attendance', 'Leave']" :feeds="['Employee portal', 'PF & ESI', 'Audit log']" />
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif
    @if ($run)
        <div class="inv-kpis" style="grid-template-columns:repeat(4,minmax(0,1fr))">
            <div class="gr-card inv-kpi"><div class="gr-kpi-label">Employees</div><div class="gr-kpi-value">{{ $run->lines->count() }}</div></div>
            <div class="gr-card inv-kpi"><div class="gr-kpi-label">Gross</div><div class="gr-kpi-value">{{ format_inr($run->lines->sum('gross')) }}</div></div>
            <div class="gr-card inv-kpi"><div class="gr-kpi-label">Net pay</div><div class="gr-kpi-value">{{ format_inr($run->lines->sum('net')) }}</div></div>
            <div class="gr-card inv-kpi"><div class="gr-kpi-label">Status</div><div class="gr-kpi-value" style="font-size:18px">{{ ucfirst($run->status) }}</div></div>
        </div>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead><tr><th>Employee</th><th class="num">Monthly</th><th class="num">Paid</th><th class="num">LOP</th><th class="num">Gross</th><th class="num">PF</th><th class="num">ESI</th><th class="num">PT</th><th class="num">Net</th><th></th></tr></thead>
                <tbody>
                    @foreach ($run->lines as $line)
                        <tr>
                            <td><b>{{ $line->employee?->name }}</b></td>
                            <td class="num">{{ format_inr($line->monthly) }}</td>
                            <td class="num">{{ $line->paid_days }}</td>
                            <td class="num">{{ $line->lop_days }}</td>
                            <td class="num">{{ format_inr($line->gross) }}</td>
                            <td class="num">{{ format_inr($line->pf_ee) }}</td>
                            <td class="num">{{ format_inr($line->esi_ee) }}</td>
                            <td class="num">{{ format_inr($line->pt) }}</td>
                            <td class="num"><b>{{ format_inr($line->net) }}</b></td>
                            <td><button type="button" class="gr-btn sm" wire:click="$set('slip', {{ $line->id }})">Payslip</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="gr-card">No payroll for this month yet. Set a monthly amount on the salary structure, then calculate.</div>
    @endif

    @if ($open)
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <strong>Payslip · {{ $open->employee?->name }}</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('slip', null)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body">
                <div class="gr-card" style="background:#fff;color:#111">
                    <h3 style="margin:0 0 8px">GARRISOL</h3>
                    <p>{{ $open->employee?->employee_code }} · {{ $open->employee?->name }}</p>
                    <p>Paid days {{ $open->paid_days }} · LOP {{ $open->lop_days }}</p>
                    <table class="gr-table">
                        <tr><td>Gross</td><td class="num">{{ format_inr($open->gross) }}</td></tr>
                        <tr><td>PF employee</td><td class="num">{{ format_inr($open->pf_ee) }}</td></tr>
                        <tr><td>ESI employee</td><td class="num">{{ format_inr($open->esi_ee) }}</td></tr>
                        <tr><td>Professional tax</td><td class="num">{{ format_inr($open->pt) }}</td></tr>
                        <tr><td><b>Net pay</b></td><td class="num"><b>{{ format_inr($open->net) }}</b></td></tr>
                    </table>
                    <p class="gr-quiet">Visible to this employee and to HR. Another employee cannot open it.</p>
                </div>
            </div>
        </aside>
    @endif
</section>

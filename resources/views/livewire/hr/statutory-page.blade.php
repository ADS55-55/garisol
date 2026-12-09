<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>PF & ESI</h1>
            <p>Contribution rows from the latest payroll. Final filings stay with Garrisol's payroll process.</p>
        </div>
    </div>
    <x-inv-links :uses="['Employees', 'Payroll']" :feeds="['Reports']" />
    @if (! $run)
        <div class="gr-card">Calculate a payroll month first.</div>
    @else
        <div class="inv-kpis" style="grid-template-columns:repeat(4,minmax(0,1fr))">
            <div class="gr-card inv-kpi"><div class="gr-kpi-label">PF members</div><div class="gr-kpi-value">{{ $run->lines->where('pf_ee', '>', 0)->count() }}</div></div>
            <div class="gr-card inv-kpi"><div class="gr-kpi-label">PF total</div><div class="gr-kpi-value">{{ format_inr($run->lines->sum('pf_ee') + $run->lines->sum('pf_er')) }}</div></div>
            <div class="gr-card inv-kpi"><div class="gr-kpi-label">ESI members</div><div class="gr-kpi-value">{{ $run->lines->where('esi_ee', '>', 0)->count() }}</div></div>
            <div class="gr-card inv-kpi"><div class="gr-kpi-label">ESI total</div><div class="gr-kpi-value">{{ format_inr($run->lines->sum('esi_ee') + $run->lines->sum('esi_er')) }}</div></div>
        </div>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead><tr><th>Employee</th><th>UAN</th><th class="num">PF EE</th><th class="num">PF ER</th><th class="num">ESI EE</th><th class="num">ESI ER</th></tr></thead>
                <tbody>
                    @foreach ($run->lines as $line)
                        <tr>
                            <td><b>{{ $line->employee?->name }}</b></td>
                            <td>{{ $line->employee?->uan ?: '—' }}</td>
                            <td class="num">{{ format_inr($line->pf_ee) }}</td>
                            <td class="num">{{ format_inr($line->pf_er) }}</td>
                            <td class="num">{{ format_inr($line->esi_ee) }}</td>
                            <td class="num">{{ format_inr($line->esi_er) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

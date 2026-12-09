@php
    $show = function ($value, string $type) {
        if ($value === null || $value === '') {
            return '—';
        }
        return match ($type) {
            'money' => format_inr((float) $value),
            'percent' => rtrim(rtrim(number_format((float) $value, 1, '.', ''), '0'), '.').'%',
            'number' => rtrim(rtrim(number_format((float) $value, 1, '.', ''), '0'), '.'),
            default => (string) $value,
        };
    };
    $query = ['period' => $period, 'from' => $from, 'to' => $to, 'salesperson' => $salesperson, 'customer' => $customer];
@endphp
<section class="gr-content">
    <a class="gr-quiet" href="{{ route($group['route']) }}" style="display:inline-flex;gap:6px;margin-bottom:8px">← {{ $group['label'] }} reports</a>
    <div class="inv-head">
        <div>
            <h1>{{ $report['title'] }}</h1>
            <p><span class="gr-pill">{{ $group['label'] }}</span> Data from {{ $report['source'] }}</p>
        </div>
        <div class="inv-actions">
            <a class="gr-btn sm" href="{{ route('reports.export', ['key' => $report['key'], 'format' => 'excel'] + $query) }}">Excel</a>
            <a class="gr-btn sm" href="{{ route('reports.export', ['key' => $report['key'], 'format' => 'pdf'] + $query) }}">PDF</a>
            <button type="button" class="gr-btn primary sm" wire:click="$set('drawer', true)">Schedule</button>
        </div>
    </div>
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif
    <div class="rpt-q">Answers: {{ $report['question'] }}</div>
    <div class="inv-toolbar">
        <select class="gr-input sm" style="width:auto" wire:model="period">
            @foreach (['today' => 'Today', 'yesterday' => 'Yesterday', 'this_week' => 'This week', 'last_week' => 'Last week', 'this_month' => 'This month', 'last_month' => 'Last month', 'this_quarter' => 'This quarter', 'this_fy' => 'This FY', 'custom' => 'Custom range'] as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
        @if ($period === 'custom')
            <input type="date" class="gr-input sm" style="width:auto" wire:model="from">
            <input type="date" class="gr-input sm" style="width:auto" wire:model="to">
        @endif
        @if (in_array('salesperson', $report['filters'], true))
            <select class="gr-input sm" style="width:auto" wire:model="salesperson"><option value="">All salespeople</option>@foreach ($people as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach</select>
        @endif
        @if (in_array('customer', $report['filters'], true))
            <select class="gr-input sm" style="width:auto" wire:model="customer"><option value="">Choose a customer</option>@foreach ($customers as $row)<option value="{{ $row->id }}">{{ $row->name }}</option>@endforeach</select>
        @endif
        <button type="button" class="gr-btn sm" wire:click="run">Run</button>
    </div>
    <div style="overflow:auto">
        <table class="gr-table">
            <thead>
                <tr>
                    @foreach ($report['columns'] as $column)
                        <th class="{{ in_array($column['type'], ['money', 'number', 'percent']) ? 'num' : '' }}">{{ $column['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        @foreach ($report['columns'] as $column)
                            <td class="{{ in_array($column['type'], ['money', 'number', 'percent']) ? 'num' : '' }}">{{ $show($row[$column['key']] ?? null, $column['type']) }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($report['columns']) }}" class="gr-muted">No rows for this filter.</td></tr>
                @endforelse
                @if ($totals)
                    <tr>
                        @foreach ($report['columns'] as $column)
                            <td class="{{ in_array($column['type'], ['money', 'number', 'percent']) ? 'num' : '' }}"><b>{{ $show($totals[$column['key']] ?? null, $column['type'] === 'text' && isset($totals[$column['key']]) && is_numeric($totals[$column['key']]) ? 'number' : $column['type']) }}</b></td>
                        @endforeach
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
    <div class="rpt-foot">
        <span>Generated {{ now()->timezone('Asia/Kolkata')->format('d M Y, H:i') }} IST · {{ $periodLabel }}</span>
        <span>{{ $totalRows }} {{ $totalRows === 1 ? 'row' : 'rows' }} · same numbers as the {{ $group['source'] }} screens</span>
        <span>Downloads are recorded in the Audit Log</span>
        @if ($schedule)<span>Scheduled {{ $schedule->frequency }} {{ $schedule->run_time }}</span>@endif
    </div>

    @if ($drawer)
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <strong>Schedule · {{ $report['title'] }}</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('drawer', false)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body">
                <div class="inv-form">
                    <div><label class="gr-label">Saved period</label><input class="gr-input" value="{{ $periodLabel }}" disabled></div>
                    <div><label class="gr-label">Frequency</label><select class="gr-input" wire:model="frequency"><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option></select></div>
                    <div><label class="gr-label">Time (IST)</label><input class="gr-input" wire:model="runTime"></div>
                    <div><label class="gr-label">Format</label><select class="gr-input" wire:model="format"><option value="pdf">PDF</option><option value="excel">Excel</option><option value="both">Both</option></select></div>
                    <div><label class="gr-label">Extra emails</label><input class="gr-input" wire:model="extraEmails" placeholder="name@company.com"></div>
                    <div><label class="gr-label">WhatsApp numbers</label><input class="gr-input" wire:model="whatsappNumbers"></div>
                    <div><label class="gr-label">Channels</label><label><input type="checkbox" wire:model="email"> Email</label> <label><input type="checkbox" wire:model="whatsapp"> WhatsApp</label></div>
                </div>
                <div class="gr-flash">WhatsApp needs an approved template. Until then that channel fails and email still goes out. The period is stored as “{{ $period }}” and recomputed at each run.</div>
            </div>
            <div class="inv-drawer-foot"><button type="button" class="gr-btn primary" style="margin-left:auto" wire:click="saveSchedule">Save schedule</button></div>
        </aside>
    @endif
</section>

<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Team Performance</h1>
            @can('reports.view')<p><a href="{{ route('reports.show', ['key' => 's9']) }}">Open report</a></p>@endcan
            <p>{{ $monthLabel }}. Ranked by booked value. Targets apply to in-house sales. Agents are listed without a target.</p>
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
            <a href="{{ route('command.targets', ['month' => $month, 'year' => $year]) }}" class="gr-btn">Set targets</a>
        </div>
    </div>
    <x-cmd-links :reads="['OPS orders', 'ACCTS receipts', 'CRM visits']" :acts="['Set Targets']" />

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Salesperson</th>
                    <th>Booked vs target</th>
                    <th>Collected vs target</th>
                    <th class="num">Visits</th>
                    <th class="num">New customers</th>
                    <th class="num">Conversion</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($cards as $card)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            <b>{{ $card['name'] }}</b>
                            <span class="gr-pill">{{ $card['is_agent'] ? 'Agent' : 'In-house' }}</span>
                        </td>
                        <td>
                            @if ($card['has_target'] && (float) $card['booked_target'] > 0)
                                <span class="inv-bar"><i style="width:{{ min(100, $card['booked_pct']) }}%;background:var(--green)"></i></span>
                                {{ format_inr($card['booked_actual']) }} · {{ $card['booked_pct'] }}%
                            @else
                                {{ format_inr($card['booked_actual']) }} <span class="gr-quiet">no target</span>
                            @endif
                        </td>
                        <td>
                            @if ($card['has_target'] && (float) $card['collected_target'] > 0)
                                <span class="inv-bar"><i style="width:{{ min(100, $card['collected_pct']) }}%;background:var(--info)"></i></span>
                                {{ format_inr($card['collected_actual']) }} · {{ $card['collected_pct'] }}%
                            @else
                                {{ format_inr($card['collected_actual']) }} <span class="gr-quiet">no target</span>
                            @endif
                        </td>
                        <td class="num">{{ $card['visits_logged'] }}</td>
                        <td class="num">{{ $card['new_customers'] }}</td>
                        <td class="num">{{ $card['conversion_rate'] }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="gr-muted">No salespeople yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="gr-card" style="margin-top:14px">
        <h3>Visit reports</h3>
        @forelse ($reports as $name => $row)
            <div class="gr-between" style="padding:6px 0"><span>{{ $name }}</span><span>{{ $row['pending'] }} pending · {{ $row['overdue'] }} overdue</span></div>
        @empty
            <p class="gr-quiet">No open visit reports.</p>
        @endforelse
    </div>
</section>

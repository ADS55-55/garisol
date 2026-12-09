<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:14px;flex-wrap:wrap;gap:12px">
        <div>
            <h1 class="gr-heading">Set Targets</h1>
            <p class="gr-subheading">
                Monthly booked and collected targets for in-house sales. Achievement is live from orders and cleared receipts.
                {{ $workingDaysLeft }} working days left · need per day = (target − achieved) ÷ days left.
            </p>
        </div>
        <div class="gr-row" style="gap:8px;flex-wrap:wrap">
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
            <a href="{{ route('command.performance', ['month' => $month, 'year' => $year]) }}" class="gr-btn">Performance board</a>
        </div>
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    @if ($canEdit)
        <div class="gr-card" style="margin-bottom:14px;display:flex;flex-wrap:wrap;gap:10px;align-items:center">
            <span class="gr-quiet">Copy previous month, then uplift</span>
            <button type="button" class="gr-btn" wire:click="copyLastMonth" wire:confirm="Overwrite this month with the previous month's targets?">Copy previous month</button>
            <div class="gr-row" style="gap:6px">
                <input type="number" class="gr-input sm" style="width:90px" step="0.5" wire:model="bulkPercent">
                <span class="gr-quiet">%</span>
                <button type="button" class="gr-btn" wire:click="applyPercent" wire:confirm="Apply {{ $bulkPercent }}% to all set targets this month?">Apply uplift</button>
            </div>
            <button type="button" class="gr-btn primary" wire:click="save" style="margin-left:auto">Save targets</button>
        </div>
    @else
        <div class="gr-flash" style="margin-bottom:14px">View only — Admin sets targets.</div>
    @endif

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Salesperson</th>
                    <th>Branch</th>
                    <th>Booked target</th>
                    <th>Achieved</th>
                    <th class="num">Need / day</th>
                    <th>Collected target</th>
                    <th>Achieved</th>
                    <th class="num">Need / day</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $i => $row)
                    @php
                        $card = $cards[$row['user_id']] ?? null;
                        $bookedActual = (float) ($card['booked_actual'] ?? 0);
                        $collectedActual = (float) ($card['collected_actual'] ?? 0);
                        $bookedTarget = (float) $row['booked_target'];
                        $collectedTarget = (float) $row['collected_target'];
                        $days = max(1, (int) $workingDaysLeft);
                        $bookedNeed = $bookedTarget > $bookedActual ? ($bookedTarget - $bookedActual) / $days : null;
                        $collectedNeed = $collectedTarget > $collectedActual ? ($collectedTarget - $collectedActual) / $days : null;
                    @endphp
                    <tr>
                        <td><strong>{{ $row['name'] }}</strong></td>
                        <td class="gr-quiet">{{ $people[$row['user_id']]?->branch?->name ?? ($people[$row['user_id']]?->territory ?: '—') }}</td>
                        <td>
                            @if ($canEdit)
                                <input type="number" class="gr-input sm" min="0" step="100" wire:model="rows.{{ $i }}.booked_target">
                            @else
                                <span class="gr-mono">{{ format_inr($row['booked_target']) }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($bookedTarget > 0)
                                <span class="inv-bar"><i style="width:{{ min(100, $bookedActual / $bookedTarget * 100) }}%;background:var(--green)"></i></span>
                                {{ round($bookedActual / $bookedTarget * 100) }}%
                            @else
                                <span class="gr-quiet">{{ format_inr($bookedActual) }}</span>
                            @endif
                        </td>
                        <td class="num">{{ $bookedNeed === null ? 'Met' : format_inr($bookedNeed) }}</td>
                        <td>
                            @if ($canEdit)
                                <input type="number" class="gr-input sm" min="0" step="100" wire:model="rows.{{ $i }}.collected_target">
                            @else
                                <span class="gr-mono">{{ format_inr($row['collected_target']) }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($collectedTarget > 0)
                                <span class="inv-bar"><i style="width:{{ min(100, $collectedActual / $collectedTarget * 100) }}%;background:var(--info)"></i></span>
                                {{ round($collectedActual / $collectedTarget * 100) }}%
                            @else
                                <span class="gr-quiet">{{ format_inr($collectedActual) }}</span>
                            @endif
                        </td>
                        <td class="num">{{ $collectedNeed === null ? 'Met' : format_inr($collectedNeed) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="gr-muted">No active in-house sales users.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

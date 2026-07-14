<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:14px;flex-wrap:wrap;gap:12px">
        <div>
            <h1 class="gr-heading">Set targets</h1>
            <p class="gr-subheading">
                In-house sales × month · booked + collected.
                Run-rate = remaining ÷ working days left (Mon–Sat)
                · {{ $workingDaysLeft }} wd left this view · {{ $workingDaysInMonth }} wd in month.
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
            <button type="button" class="gr-btn" wire:click="copyLastMonth" wire:confirm="Overwrite this month with last month's targets?">Copy last month</button>
            <div class="gr-row" style="gap:6px">
                <input type="number" class="gr-input sm" style="width:90px" step="0.5" wire:model="bulkPercent">
                <button type="button" class="gr-btn" wire:click="applyPercent" wire:confirm="Apply {{ $bulkPercent }}% to all set targets this month?">Apply %</button>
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
                    <th>Booked target (₹)</th>
                    <th>Collected target (₹)</th>
                    <th>Implied booked /wd</th>
                    <th>Implied collected /wd</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $i => $row)
                    <tr>
                        <td><strong>{{ $row['name'] }}</strong></td>
                        <td>
                            @if ($canEdit)
                                <input type="number" class="gr-input sm" min="0" step="100" wire:model="rows.{{ $i }}.booked_target">
                            @else
                                <span class="gr-mono">{{ format_inr($row['booked_target']) }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($canEdit)
                                <input type="number" class="gr-input sm" min="0" step="100" wire:model="rows.{{ $i }}.collected_target">
                            @else
                                <span class="gr-mono">{{ format_inr($row['collected_target']) }}</span>
                            @endif
                        </td>
                        <td class="gr-mono gr-quiet">
                            {{ $workingDaysInMonth > 0 ? format_inr(((float) $row['booked_target']) / $workingDaysInMonth) : '—' }}
                        </td>
                        <td class="gr-mono gr-quiet">
                            {{ $workingDaysInMonth > 0 ? format_inr(((float) $row['collected_target']) / $workingDaysInMonth) : '—' }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="gr-muted">No active in-house sales users.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

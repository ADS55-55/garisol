<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:14px;flex-wrap:wrap;gap:12px">
        <div>
            <h1 class="gr-heading">Performance board</h1>
            <p class="gr-subheading">{{ $monthLabel }} · ranked by <strong>collected</strong> · gold ring = &gt;100%</p>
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
            <a href="{{ route('command.targets', ['month' => $month, 'year' => $year]) }}" class="gr-btn">Set targets</a>
        </div>
    </div>

    @if (count($cards) === 0)
        <div class="gr-card gr-muted">No in-house salespeople yet.</div>
    @else
        <div class="perf-grid">
            @foreach ($cards as $card)
                <x-performance-card :card="$card" />
            @endforeach
        </div>
    @endif
</section>

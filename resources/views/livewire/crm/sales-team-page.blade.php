<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:14px;flex-wrap:wrap;gap:12px">
        <div>
            <h1 class="gr-heading">Sales team</h1>
            <p class="gr-subheading">{{ $monthLabel }} · in-house + agents · ranked by collected</p>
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
            @can('targets.view')
                <a href="{{ route('command.performance', ['month' => $month, 'year' => $year]) }}" class="gr-btn">Full board</a>
            @endcan
        </div>
    </div>

    <div class="perf-grid">
        @forelse ($cards as $card)
            <x-performance-card :card="$card" />
        @empty
            <div class="gr-card gr-muted">No salespeople yet.</div>
        @endforelse
    </div>
</section>

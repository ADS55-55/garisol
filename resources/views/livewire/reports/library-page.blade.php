<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>{{ $group ? $groups[$group]['label'].' reports' : 'Reports' }}</h1>
            <p>{{ $reports->count() }} reports{{ $group ? ' · data from '.$groups[$group]['source'].' · visible to '.$groups[$group]['who'] : '. Pick one, set the dates, read it, download it, or have it sent.' }}</p>
        </div>
        <input class="gr-input" style="width:240px" wire:model.live.debounce.300ms="q" placeholder="Search reports">
    </div>

    @if (! $group)
        <div class="rpt-how">
            <div><b>1 · Pick a report</b>Each card says the question it answers.</div>
            <div><b>2 · Set filters</b>Dates, person or customer.</div>
            <div><b>3 · Read or download</b>On screen, Excel or PDF.</div>
            <div><b>4 · Schedule it</b>Daily, weekly or monthly.</div>
        </div>
        @foreach ($groups as $key => $meta)
            @php $slice = ($grouped[$key] ?? collect())->take(3); @endphp
            @if ($slice->isNotEmpty())
                <div class="cmd-section">{{ $meta['label'] }} <span class="gr-quiet" style="margin-left:8px;letter-spacing:0;text-transform:none;font-weight:500">{{ ($grouped[$key] ?? collect())->count() }} reports · {{ $meta['source'] }}</span>
                    <a class="cmd-drill" href="{{ route($meta['route']) }}">See all</a>
                </div>
                <div class="rpt-grid">
                    @foreach ($slice as $report)
                        @include('livewire.reports.card', ['report' => $report, 'meta' => $meta, 'scheduled' => $scheduled])
                    @endforeach
                </div>
            @endif
        @endforeach
    @else
        <div class="rpt-grid">
            @foreach ($reports as $report)
                @include('livewire.reports.card', ['report' => $report, 'meta' => $groups[$group], 'scheduled' => $scheduled])
            @endforeach
        </div>
    @endif
</section>

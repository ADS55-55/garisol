<section class="gr-content">
    <div class="pm-back-row">@include('partials.back-button')</div>
    @unless ($screen['key'] === 'accounts')
        <div class="pm-hero">
            <div>
                <div class="pm-crumb"><a href="{{ route('control.masters') }}">Masters</a> · {{ $screen['label'] }}</div>
                <h1>{{ $screen['label'] }}</h1>
                <p>{{ $screen['description'] }}</p>
            </div>
        </div>
    @endunless

    <div class="pm-panel">
        @livewire($screen['component'], key('master-'.$screen['key']))
    </div>
</section>

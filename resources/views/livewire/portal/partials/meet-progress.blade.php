@php
    $meetStep = $meetStep ?? 1;
@endphp
<nav class="portal-progress" aria-label="Meet new progress">
    @foreach ([1 => 'Lead', 2 => 'Visit', 3 => 'Onboard'] as $n => $label)
        <div class="portal-progress-item {{ $meetStep === $n ? 'is-current' : ($meetStep > $n ? 'is-done' : '') }}">
            <span class="portal-progress-dot">{{ $meetStep > $n ? '✓' : $n }}</span>
            <span class="portal-progress-label">{{ $label }}</span>
        </div>
        @if ($n < 3)
            <div class="portal-progress-line {{ $meetStep > $n ? 'is-done' : '' }}"></div>
        @endif
    @endforeach
</nav>

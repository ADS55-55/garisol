@props(['reads' => [], 'acts' => []])
<div class="inv-links">
    <b>Reads</b>
    @foreach ($reads as $label)
        <span class="inv-lk">{{ $label }}</span>
    @endforeach
    @if (count($acts))
        <b>Acts on</b>
        @foreach ($acts as $label)
            <span class="inv-lk">{{ $label }}</span>
        @endforeach
    @endif
</div>

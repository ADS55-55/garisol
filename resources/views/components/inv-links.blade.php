@props(['uses' => [], 'feeds' => []])
<div class="inv-links">
    <b>Uses</b>
    @foreach ($uses as $label)
        <span class="inv-lk">{{ $label }}</span>
    @endforeach
    <b>Feeds</b>
    @foreach ($feeds as $label)
        <span class="inv-lk">{{ $label }}</span>
    @endforeach
</div>

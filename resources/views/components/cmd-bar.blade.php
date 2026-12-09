@props(['label', 'value' => 0, 'max' => 1, 'text' => null, 'href' => null])
@php $width = $max > 0 ? min(100, ((float) $value / (float) $max) * 100) : 0; @endphp
@if ($href)
    <a href="{{ $href }}" class="cmd-hbar">
@else
    <div class="cmd-hbar">
@endif
    <span class="lb">{{ $label }}</span>
    <span class="tr"><i style="width:{{ $width }}%"></i></span>
    <span class="v">{{ $text ?? format_inr($value) }}</span>
@if ($href)
    </a>
@else
    </div>
@endif

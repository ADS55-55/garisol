@props([
    'title' => 'Nothing here yet',
    'body' => null,
    'icon' => 'inbox',
])

<div {{ $attributes->merge(['class' => 'gr-empty']) }}>
    <div class="gr-empty-icon"><i data-lucide="{{ $icon }}"></i></div>
    <div class="gr-empty-title">{{ $title }}</div>
    @if ($body)
        <p class="gr-empty-body">{{ $body }}</p>
    @endif
    @isset($slot)
        @if (trim((string) $slot) !== '')
            <div class="gr-empty-actions">{{ $slot }}</div>
        @endif
    @endisset
</div>

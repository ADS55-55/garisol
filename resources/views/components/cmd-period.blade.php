@props(['period' => 'mtd'])
<div class="inv-seg">
    @foreach (['today' => 'Today', 'mtd' => 'MTD', 'qtd' => 'QTD', 'fy' => 'FY'] as $key => $label)
        <button type="button" class="{{ $period === $key ? 'on' : '' }}" wire:click="$set('period', '{{ $key }}')">{{ $label }}</button>
    @endforeach
</div>

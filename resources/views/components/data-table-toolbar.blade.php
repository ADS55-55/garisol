@props(['search' => '', 'perPage' => 15])
<div class="gr-between" style="margin-bottom:14px;flex-wrap:wrap">
    <div class="gr-row" style="flex:1;min-width:220px">
        <input type="search" class="gr-input" style="max-width:280px" placeholder="Search…" wire:model.live.debounce.300ms="search" value="{{ $search }}">
    </div>
    <div class="gr-row">
        <select class="gr-input sm" style="width:90px" wire:model.live="perPage">
            <option value="10">10</option>
            <option value="15">15</option>
            <option value="25">25</option>
            <option value="50">50</option>
        </select>
        {{ $slot }}
    </div>
</div>

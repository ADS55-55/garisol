<div x-data @keydown.window.meta.k.prevent="$wire.set('open', true)" @keydown.window.ctrl.k.prevent="$wire.set('open', true)" @keydown.window.escape="$wire.set('open', false)">
    <button type="button" class="gr-search" title="Search" wire:click="$set('open', true)">
        <i data-lucide="search"></i>
        <span style="flex:1;text-align:left">Search anything…</span>
        <kbd class="gr-mono">⌘K</kbd>
    </button>
    <div x-show="$wire.open" x-cloak>
        <div style="position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:80" wire:click="$set('open', false)"></div>
        <div class="gr-card" style="position:fixed;top:72px;left:50%;transform:translateX(-50%);width:min(560px,92vw);z-index:90">
            <input class="gr-input" placeholder="Customers, leads, products, orders, invoices, employees" wire:model.live.debounce.200ms="q">
            <div style="margin-top:10px;display:grid;gap:6px">
                @forelse ($hits as $hit)
                    <a href="{{ $hit['url'] }}" style="display:flex;justify-content:space-between;gap:12px;text-decoration:none;color:inherit;padding:8px;border-radius:8px">
                        <span><b>{{ $hit['label'] }}</b> <span class="gr-quiet">{{ $hit['hint'] }}</span></span>
                        <span class="gr-pill">{{ $hit['kind'] }}</span>
                    </a>
                @empty
                    <p class="gr-quiet">{{ strlen(trim($q)) < 2 ? 'Type at least two characters.' : 'Nothing matches.' }}</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

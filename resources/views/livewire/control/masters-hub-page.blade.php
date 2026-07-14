<section class="gr-content">
    <h1 class="gr-heading">Masters</h1>
    <p class="gr-subheading">Reference data for products, logistics, pricing, and document numbering.</p>

    <div class="gr-master-grid">
        @foreach ($cards as $card)
            <button type="button" class="gr-master-card" wire:click="openPanel('{{ $card['key'] }}')">
                <div class="gr-between" style="margin-bottom:18px">
                    <span class="gr-kpi-label">{{ $card['label'] }}</span>
                    <i data-lucide="{{ $card['icon'] }}" style="width:18px;height:18px;color:var(--muted)"></i>
                </div>
                <div class="gr-kpi-value">{{ number_format($card['count']) }}</div>
            </button>
        @endforeach
    </div>
</section>

@if ($panel)
    <div class="gr-drawer-backdrop" wire:click="closePanel"></div>
    <aside class="gr-drawer" wire:key="drawer-{{ $panel }}">
        <div class="gr-drawer-head">
            <div>
                <div class="gr-kpi-label">Master</div>
                <strong style="font-size:18px">
                    {{ collect($cards)->firstWhere('key', $panel)['label'] ?? 'Panel' }}
                </strong>
            </div>
            <button type="button" class="gr-icon-btn" wire:click="closePanel"><i data-lucide="x"></i></button>
        </div>
        <div class="gr-drawer-body">
            @if ($panel === 'categories')
                <livewire:control.masters.categories-panel :key="'panel-categories'" />
            @elseif ($panel === 'products')
                <livewire:control.masters.products-panel :key="'panel-products'" />
            @elseif ($panel === 'prices')
                <livewire:control.masters.customer-prices-panel :key="'panel-prices'" />
            @elseif ($panel === 'suppliers')
                <livewire:control.masters.suppliers-panel :key="'panel-suppliers'" />
            @elseif ($panel === 'warehouses')
                <livewire:control.masters.warehouses-panel :key="'panel-warehouses'" />
            @elseif ($panel === 'uom')
                <livewire:control.masters.units-panel :key="'panel-uom'" />
            @elseif ($panel === 'terms')
                <livewire:control.masters.payment-terms-panel :key="'panel-terms'" />
            @elseif ($panel === 'series')
                <livewire:control.masters.number-series-panel :key="'panel-series'" />
            @endif
        </div>
    </aside>
@endif

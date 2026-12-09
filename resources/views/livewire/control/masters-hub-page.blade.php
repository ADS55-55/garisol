<div
    x-data
    x-on:keydown.escape.window="if (!document.querySelector('.gr-modal')) $wire.closePanel()"
    x-effect="document.body.classList.toggle('gr-drawer-open', @js((bool) $panel))"
>
<section class="gr-content">
    <h1 class="gr-heading">Masters</h1>
    <p class="gr-subheading">Reference data every workspace reads. Click a card to manage it.</p>

    @foreach (collect($cards)->groupBy('group') as $group => $groupCards)
        <h2 class="gr-section-title" style="margin-top:22px;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:var(--quiet)">{{ $group }}</h2>
        <div class="gr-master-grid">
            @foreach ($groupCards as $card)
                <button type="button" class="gr-master-card {{ $panel === $card['key'] ? 'is-open' : '' }}" wire:click.stop="openPanel('{{ $card['key'] }}')">
                    <div class="gr-between" style="margin-bottom:18px">
                        <span class="gr-kpi-label">{{ $card['label'] }}</span>
                        <i data-lucide="{{ $card['icon'] }}" style="width:18px;height:18px;color:var(--muted)"></i>
                    </div>
                    <div class="gr-kpi-value">{{ number_format($card['count']) }}</div>
                    @if (!empty($card['hint']))
                        <div class="gr-quiet" style="margin-top:6px;font-size:12px">{{ $card['hint'] }}</div>
                    @endif
                </button>
            @endforeach
        </div>
    @endforeach
</section>

@if ($panel)
    <div class="gr-drawer-backdrop" style="pointer-events:none" aria-hidden="true"></div>
    <aside class="gr-drawer" style="height:100dvh;max-height:100dvh;overflow:hidden" wire:key="drawer-{{ $panel }}">
        <div class="gr-drawer-head">
            <div>
                <div class="gr-kpi-label">Master</div>
                <strong style="font-size:18px">
                    {{ collect($cards)->firstWhere('key', $panel)['label'] ?? 'Panel' }}
                </strong>
            </div>
            <button type="button" class="gr-icon-btn" wire:click.stop="closePanel" aria-label="Close"><i data-lucide="x"></i></button>
        </div>
        <div class="gr-drawer-body" style="min-height:0">
            @switch($panel)
                @case('products') <livewire:control.masters.products-panel :key="'panel-products'" /> @break
                @case('categories') <livewire:control.masters.categories-panel :key="'panel-categories'" /> @break
                @case('chemgroups') <livewire:control.masters.chemical-groups-panel :key="'panel-chem'" /> @break
                @case('uom') <livewire:control.masters.units-panel :key="'panel-uom'" /> @break
                @case('warehouses') <livewire:control.masters.warehouses-panel :key="'panel-warehouses'" /> @break
                @case('suppliers') <livewire:control.masters.suppliers-panel :key="'panel-suppliers'" /> @break
                @case('terms') <livewire:control.masters.payment-terms-panel :key="'panel-terms'" /> @break
                @case('grading') <livewire:control.masters.customer-grades-panel :key="'panel-grades'" /> @break
                @case('prices') <livewire:control.masters.customer-prices-panel :key="'panel-prices'" /> @break
                @case('series') <livewire:control.masters.number-series-panel :key="'panel-series'" /> @break
                @case('leadsources') <livewire:control.masters.lead-sources-panel :key="'panel-sources'" /> @break
                @case('org') <livewire:control.masters.org-units-panel :key="'panel-org'" /> @break
                @case('trials') <livewire:control.masters.trial-parameters-panel :key="'panel-trials'" /> @break
            @endswitch
        </div>
    </aside>
@endif
</div>

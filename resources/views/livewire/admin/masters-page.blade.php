<section class="gr-content">
    <h1 class="gr-heading">Masters</h1>
    <p class="gr-subheading">Reference lists used across the field portal and CRM.</p>

    <div class="gr-master-grid">
        @foreach ($cards as $card)
            <button type="button" class="gr-master-card" wire:click="openPanel('{{ $card['key'] }}')">
                <div class="gr-between" style="margin-bottom:12px">
                    <span class="gr-kpi-label">{{ $card['label'] }}</span>
                    <i data-lucide="{{ $card['icon'] }}" style="width:18px;height:18px;color:var(--muted)"></i>
                </div>
                <div class="gr-kpi-value" style="margin-top:0">{{ number_format($card['count']) }}</div>
                @if (! empty($card['hint']))
                    <p class="gr-muted" style="font-size:12px;margin:10px 0 0;line-height:1.4">{{ $card['hint'] }}</p>
                @endif
            </button>
        @endforeach
    </div>
</section>

@if ($panel)
    <div class="gr-drawer-backdrop" wire:click="closePanel"></div>
    <aside class="gr-drawer" wire:key="admin-drawer-{{ $panel }}">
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
            @if ($panel === 'sources')
                <livewire:control.masters.lead-sources-panel :key="'panel-sources'" />
            @endif
        </div>
    </aside>
@endif

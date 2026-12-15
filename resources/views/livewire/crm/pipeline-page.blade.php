<section class="gr-content">
    @php
        $dealCount = collect($columns)->sum('count');
        $dealValue = collect($columns)->sum('value');
        $stalled = collect($columns)->sum(fn ($column) => collect($column['cards'])->where('stalled', true)->count());
    @endphp

    <div class="leads-kpi-grid so-kpi-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))">
        <div class="leads-kpi tone-converted" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Deals</span>
                <span class="leads-kpi-icon"><i data-lucide="kanban-square"></i></span>
            </div>
            <div class="leads-kpi-value">{{ number_format($dealCount) }}</div>
            <div class="leads-kpi-foot">Open across every stage</div>
        </div>
        <div class="leads-kpi tone-hold" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Value</span>
                <span class="leads-kpi-icon"><i data-lucide="wallet"></i></span>
            </div>
            <div class="leads-kpi-value">{{ format_inr($dealValue) }}</div>
            <div class="leads-kpi-foot">Order value on the board</div>
        </div>
        <div class="leads-kpi tone-open" style="cursor:default">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Stalled</span>
                <span class="leads-kpi-icon"><i data-lucide="circle-pause"></i></span>
            </div>
            <div class="leads-kpi-value">{{ number_format($stalled) }}</div>
            <div class="leads-kpi-foot">Sitting 14 days or more</div>
        </div>
    </div>

    <div class="inv-board">
        @foreach ($columns as $column)
            <div class="inv-col">
                <div class="inv-col-h">{{ $column['label'] }}<span>{{ $column['count'] }}</span></div>
                <div style="font-size:18px;font-weight:800;padding:0 4px 4px">{{ format_inr($column['value']) }}</div>
                @if ($column['conversion'] !== null)
                    <div class="gr-quiet" style="padding:0 4px 10px">{{ $column['conversion'] }}% from the previous stage</div>
                @endif
                @forelse ($column['cards'] as $card)
                    <a href="{{ $card['url'] }}" class="inv-scard">
                        <div class="p">{{ $card['title'] }}</div>
                        <div class="m">{{ $card['value'] > 0 ? format_inr($card['value']) : '—' }} · {{ $card['owner'] ?: 'Unassigned' }}</div>
                        <div class="ft">
                            <span class="gr-pill {{ $card['type'] === 'lead' ? 'info' : '' }}">{{ $card['days'] }}d in stage</span>
                            @if ($card['stalled'])<span class="gr-pill warn">Stalled</span>@endif
                        </div>
                    </a>
                @empty
                    <p class="gr-quiet" style="padding:4px">Empty</p>
                @endforelse
            </div>
        @endforeach
    </div>
</section>

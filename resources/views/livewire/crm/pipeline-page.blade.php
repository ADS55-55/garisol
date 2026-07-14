<section class="gr-content">
    <h1 class="gr-heading">Pipeline</h1>
    <p class="gr-subheading">Read-only v1 — stages derived from leads, visits, orders, and invoices. Click a card to open it.</p>

    <div class="gr-kanban" style="padding-top:4px">
        @foreach ($columns as $column)
            <div class="gr-column" style="width:220px">
                <div class="gr-column-title">
                    <span>{{ $column['label'] }}</span>
                    <span class="gr-badge">{{ $column['count'] }}</span>
                </div>
                <div class="gr-quiet" style="font-size:11px;padding:0 4px 10px">
                    {{ format_inr_short($column['value']) }}
                </div>

                @forelse ($column['cards'] as $card)
                    <a href="{{ $card['url'] }}" class="gr-deal" style="display:block;text-decoration:none;color:inherit">
                        <div class="gr-between" style="margin-bottom:6px">
                            <span class="gr-pill {{ $card['type'] === 'lead' ? 'warn' : 'info' }}">{{ $card['type'] }}</span>
                            <span class="gr-quiet" style="font-size:10px">{{ $card['meta'] }}</span>
                        </div>
                        <div style="font-weight:700;font-size:13px">{{ $card['title'] }}</div>
                        <div class="gr-muted" style="font-size:11px;margin-top:4px">{{ $card['subtitle'] }}</div>
                        <div class="gr-deal-value" style="font-size:16px">{{ $card['value'] > 0 ? format_inr_short($card['value']) : '—' }}</div>
                        <div class="gr-quiet" style="font-size:11px">{{ $card['owner'] }}</div>
                    </a>
                @empty
                    <div class="gr-muted" style="font-size:12px;padding:8px 4px">Empty</div>
                @endforelse
            </div>
        @endforeach
    </div>
</section>

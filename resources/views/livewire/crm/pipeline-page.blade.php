<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Pipeline</h1>
            <p class="gr-subheading">Every live deal by stage. Order placed, invoiced and collected move from OPS and Accounts.</p>
        </div>
    </div>
    <x-inv-links :uses="['Leads & visits', 'OPS Orders & invoices', 'ACCTS Receipts']" :feeds="['CMD Sales analysis', 'RPT']" />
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

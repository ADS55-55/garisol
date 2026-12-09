<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Sales Team</h1>
            <p class="gr-subheading">Everyone's live numbers for {{ $monthLabel }}. Pick a person to drill in.</p>
        </div>
        <div class="inv-actions">
            <div class="inv-seg">
                <button type="button" class="{{ $kind === 'all' ? 'on' : '' }}" wire:click="$set('kind', 'all')">All</button>
                <button type="button" class="{{ $kind === 'inhouse' ? 'on' : '' }}" wire:click="$set('kind', 'inhouse')">In-house</button>
                <button type="button" class="{{ $kind === 'agent' ? 'on' : '' }}" wire:click="$set('kind', 'agent')">Agent</button>
            </div>
            <select class="gr-input" style="width:auto" wire:model.live="month">
                @for ($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}">{{ \Illuminate\Support\Carbon::create(null, $m, 1)->format('M') }}</option>
                @endfor
            </select>
            <select class="gr-input" style="width:auto" wire:model.live="year">
                @for ($y = now()->year - 1; $y <= now()->year + 1; $y++)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endfor
            </select>
        </div>
    </div>
    <x-inv-links :uses="['OPS Orders', 'ACCTS Receipts', 'Visits & reports', 'CMD Targets']" :feeds="['CMD Team performance', 'RPT Leaderboard']" />

    <div class="crm-people">
        @forelse ($cards as $card)
            <button type="button" class="crm-person {{ ($selected['user_id'] ?? null) === $card['user_id'] ? 'on' : '' }}" wire:click="$set('person', {{ $card['user_id'] }})">
                <div class="nm"><span class="gr-avatar">{{ strtoupper(substr($card['name'], 0, 2)) }}</span><div>{{ $card['name'] }}<div class="gr-quiet" style="font-size:11px;font-weight:500">{{ $card['is_agent'] ? 'Agent'.($card['agency_name'] ? ' · '.$card['agency_name'] : '') : 'In-house' }}</div></div></div>
                <div class="g">
                    <div>Booked<b>{{ format_inr($card['booked_actual']) }}</b></div>
                    <div>Collected<b>{{ format_inr($card['collected_actual']) }}</b></div>
                    <div>Visits<b>{{ $card['visits_logged'] }}</b></div>
                    <div>Customers<b>{{ $card['book_size'] }}</b></div>
                </div>
            </button>
        @empty
            <div class="gr-card gr-muted">No salespeople yet.</div>
        @endforelse
    </div>

    <div class="gr-kpi-label" style="margin:8px 0 10px">Comparison · {{ $monthLabel }}</div>
    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Person</th><th>Type</th><th class="num">Customers</th><th>Booked vs target</th><th>Collected vs target</th><th class="num">Visits</th><th class="num">New customers</th><th class="num">Conversion</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cards as $card)
                    <tr>
                        <td><b>{{ $card['name'] }}</b></td>
                        <td><span class="gr-pill {{ $card['is_agent'] ? 'info' : '' }}">{{ $card['is_agent'] ? 'Agent' : 'In-house' }}</span></td>
                        <td class="num">{{ $card['book_size'] }}</td>
                        <td>
                            @if ($card['has_target'])
                                <span class="inv-bar"><i style="width:{{ min(100, $card['booked_pct']) }}%;background:var(--green)"></i></span> {{ $card['booked_pct'] }}%
                            @else
                                <span class="gr-quiet">{{ format_inr($card['booked_actual']) }} · no target</span>
                            @endif
                        </td>
                        <td>
                            @if ($card['has_target'])
                                <span class="inv-bar"><i style="width:{{ min(100, $card['collected_pct']) }}%;background:var(--info)"></i></span> {{ $card['collected_pct'] }}%
                            @else
                                <span class="gr-quiet">{{ format_inr($card['collected_actual']) }} · no target</span>
                            @endif
                        </td>
                        <td class="num">{{ $card['visits_logged'] }}</td>
                        <td class="num">{{ $card['new_customers'] }}</td>
                        <td class="num">{{ $card['conversion_rate'] }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($selected)
        <div class="gr-kpi-label" style="margin:18px 0 10px">{{ $selected['name'] }} · drill-down</div>
        <div class="inv-split">
            <div class="gr-card">
                <div class="gr-kpi-label" style="margin-bottom:8px">Customers ({{ $customers->count() }})</div>
                @forelse ($customers as $customer)
                    <div class="ac-esc">
                        <div style="flex:1"><b>{{ $customer->name }}</b></div>
                        @if ($customer->grade)<span class="gr-pill">{{ $customer->grade->code }}</span>@endif
                        @if ($customer->bounced_count > 0)<span class="gr-pill danger">{{ $customer->bounced_count }} bounced</span>@endif
                    </div>
                @empty
                    <p class="gr-muted">No customers on this book.</p>
                @endforelse
            </div>
            <div class="gr-card">
                <div class="gr-kpi-label" style="margin-bottom:8px">Recent activity</div>
                @foreach ($recentOrders as $order)
                    <div style="padding:8px 0;border-top:1px solid var(--border)"><b>Order {{ $order->so_number }}</b><div class="gr-quiet">{{ format_inr($order->grand_total) }} · {{ $order->order_date?->format('d M') }}</div></div>
                @endforeach
                @foreach ($activity as $visit)
                    <div style="padding:8px 0;border-top:1px solid var(--border)"><b>Visit · {{ $visit->customer?->name ?? $visit->lead?->company_name }}</b><div class="gr-quiet">{{ $visit->visit_date?->timezone('Asia/Kolkata')->format('d M H:i') }} · {{ str_replace('_', ' ', $visit->outcome?->value ?? '') }}</div></div>
                @endforeach
                @if ($recentOrders->isEmpty() && $activity->isEmpty())
                    <p class="gr-muted">Nothing logged this view yet.</p>
                @endif
            </div>
        </div>
    @endif
</section>

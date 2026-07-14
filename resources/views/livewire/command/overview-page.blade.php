<section class="gr-content overview">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:16px;flex-wrap:wrap;gap:10px">
        <div>
            <h1 class="gr-heading">Good {{ $greeting }}, {{ $firstName }}.</h1>
            <p class="gr-subheading">Command overview · live rollups (cached 60s)</p>
        </div>
        <a href="{{ route('command.performance') }}" class="gr-btn">Performance board</a>
    </div>

    {{-- KPI cards --}}
    <div class="overview-kpis">
        @foreach ($kpis as $kpi)
            <a href="{{ $kpi['url'] }}" class="gr-card overview-kpi {{ !empty($kpi['glow']) ? 'glow-collected' : '' }}">
                <div class="gr-between" style="margin-bottom:6px">
                    <div class="gr-kpi-label" style="margin:0">{{ $kpi['label'] }}</div>
                    <span class="overview-delta {{ $kpi['delta_positive'] ? 'up' : 'down' }}">
                        {{ $kpi['delta_pct'] > 0 ? '+' : '' }}{{ $kpi['delta_pct'] }}%
                    </span>
                </div>
                <div class="gr-kpi-value" style="font-size:24px;margin-bottom:8px">
                    @if ($kpi['format'] === 'money')
                        {{ format_inr($kpi['value']) }}
                    @elseif ($kpi['format'] === 'pct')
                        {{ $kpi['value'] }}%
                    @else
                        {{ number_format($kpi['value']) }}
                    @endif
                </div>
                <div style="height:36px">
                    <x-chart
                        :id="'kpi-spark-'.$kpi['id']"
                        type="line"
                        :labels="$kpi['spark']['labels']"
                        :datasets="[[
                            'label' => $kpi['label'],
                            'data' => $kpi['spark']['values'],
                            'borderColor' => !empty($kpi['glow']) ? '#4ade80' : '#1f7a4c',
                            'backgroundColor' => 'transparent',
                            'borderWidth' => 1.25,
                        ]]"
                        :height="36"
                    />
                </div>
            </a>
        @endforeach
    </div>

    <div class="overview-main">
        <div class="gr-card">
            <div class="gr-between" style="margin-bottom:10px">
                <div>
                    <div class="gr-kpi-label" style="margin-bottom:2px">Booked vs Billed vs Collected</div>
                    <div class="gr-quiet" style="font-size:11px">Last 90 days · danger tint = billed↔collected gap</div>
                </div>
            </div>
            <x-chart
                id="hero-trend"
                type="line"
                :labels="$hero['labels']"
                :show-legend="true"
                :show-y="true"
                :height="280"
                :datasets="[
                    [
                        'label' => 'Booked',
                        'data' => $hero['booked'],
                        'borderColor' => '#1f7a4c',
                        'backgroundColor' => 'transparent',
                        'borderWidth' => 2,
                    ],
                    [
                        'label' => 'Billed',
                        'data' => $hero['billed'],
                        'borderColor' => '#c9a227',
                        'backgroundColor' => 'transparent',
                        'borderWidth' => 2,
                    ],
                    [
                        'label' => 'Collected',
                        'data' => $hero['collected'],
                        'borderColor' => '#4a90d9',
                        'borderWidth' => 2,
                        'fill' => [
                            'target' => '-1',
                            'above' => 'rgba(220,90,90,.22)',
                            'below' => 'rgba(220,90,90,.22)',
                        ],
                    ],
                ]"
            />
        </div>

        <div class="gr-card">
            <div class="gr-kpi-label" style="margin-bottom:10px">Receivables ageing</div>
            <x-chart
                id="ageing-bar"
                type="bar"
                :labels="['Outstanding']"
                :show-legend="true"
                :show-y="true"
                :height="280"
                :datasets="[
                    [
                        'label' => '0–15',
                        'data' => [$ageing['values'][0] ?? 0],
                        'backgroundColor' => 'rgba(31,122,76,.65)',
                        'borderWidth' => 0,
                        'borderRadius' => 4,
                    ],
                    [
                        'label' => '16–30',
                        'data' => [$ageing['values'][1] ?? 0],
                        'backgroundColor' => 'rgba(74,144,217,.65)',
                        'borderWidth' => 0,
                    ],
                    [
                        'label' => '31–60',
                        'data' => [$ageing['values'][2] ?? 0],
                        'backgroundColor' => 'rgba(217,146,43,.65)',
                        'borderWidth' => 0,
                    ],
                    [
                        'label' => '60+',
                        'data' => [$ageing['values'][3] ?? 0],
                        'backgroundColor' => 'rgba(220,90,90,.65)',
                        'borderWidth' => 0,
                        'borderRadius' => 4,
                    ],
                ]"
            />
            <a href="{{ route('ops.accounts.receivables') }}" class="gr-btn" style="margin-top:12px;height:28px">Open receivables</a>
        </div>
    </div>

    <div class="overview-three" style="margin-top:14px">
        <div class="gr-card">
            <div class="gr-between" style="margin-bottom:10px">
                <div class="gr-kpi-label" style="margin:0">Action inbox</div>
                <span class="gr-quiet" style="font-size:11px">{{ count($inbox) }} items</span>
            </div>
            <div class="overview-inbox">
                @forelse ($inbox as $item)
                    <a href="{{ $item['url'] }}" class="overview-inbox-row">
                        <div>
                            <div style="font-weight:600;font-size:12px">{{ $item['label'] }}</div>
                            <div class="gr-muted" style="font-size:11px;margin-top:2px">{{ $item['detail'] }}</div>
                        </div>
                        <span class="gr-pill {{ $item['tone'] === 'danger' ? 'danger' : 'warn' }}">{{ str_replace('_', ' ', $item['type']) }}</span>
                    </a>
                @empty
                    <p class="gr-muted" style="font-size:13px;margin:0">Inbox clear.</p>
                @endforelse
            </div>
        </div>

        <div class="gr-card">
            <div class="gr-between" style="margin-bottom:10px">
                <div class="gr-kpi-label" style="margin:0">Team · collected</div>
                <a href="{{ route('command.performance') }}" class="gr-btn" style="height:28px">Full board</a>
            </div>
            @forelse ($team as $card)
                <a href="{{ route('command.performance') }}" class="overview-rank-row">
                    <span class="perf-rank">#{{ $card['rank'] }}</span>
                    <div style="flex:1;min-width:0">
                        <div style="font-weight:600;font-size:13px">{{ $card['name'] }}</div>
                        <div class="gr-quiet" style="font-size:10px">
                            @if (!empty($card['has_target']))
                                {{ $card['collected_pct'] }}% collected
                            @else
                                No target
                            @endif
                        </div>
                    </div>
                    <span class="gr-mono" style="font-size:12px">{{ format_inr($card['collected_actual']) }}</span>
                </a>
            @empty
                <p class="gr-muted" style="font-size:13px">No in-house sales yet.</p>
            @endforelse
        </div>

        <div class="gr-card">
            <div class="gr-kpi-label" style="margin-bottom:10px">Top customers · billed MTD</div>
            @forelse ($topCustomers as $i => $row)
                <a href="{{ route('crm.customers.show', $row['customer_id']) }}" class="overview-rank-row">
                    <span class="gr-quiet" style="font-size:11px;width:18px">{{ $i + 1 }}</span>
                    <div style="flex:1;min-width:0">
                        <div style="font-weight:600;font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $row['name'] }}</div>
                        <div class="gr-mono gr-quiet" style="font-size:10px">{{ $row['customer_code'] }}</div>
                    </div>
                    <span class="gr-mono" style="font-size:12px">{{ format_inr($row['billed']) }}</span>
                </a>
            @empty
                <p class="gr-muted" style="font-size:13px">No invoices this month.</p>
            @endforelse
        </div>
    </div>

    <div class="gr-card" style="margin-top:14px">
        <div class="gr-kpi-label" style="margin-bottom:10px">Top products · qty MTD</div>
        <div class="overview-products">
            @forelse ($topProducts as $i => $row)
                <div class="overview-product">
                    <span class="gr-quiet" style="font-size:11px">{{ $i + 1 }}</span>
                    <div style="min-width:0">
                        <div style="font-weight:600;font-size:12px">{{ $row['item_code'] }}</div>
                        <div class="gr-muted" style="font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $row['name'] }}</div>
                    </div>
                    <span class="gr-mono">{{ rtrim(rtrim(number_format($row['qty'], 3, '.', ''), '0'), '.') }}</span>
                </div>
            @empty
                <p class="gr-muted" style="font-size:13px;margin:0">No orders this month.</p>
            @endforelse
        </div>
    </div>
</section>

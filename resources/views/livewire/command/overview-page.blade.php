<section class="gr-content cmd-dash">
    <div class="ta-grid">
        @php
            $heads = [
                ['Booked', (float) $figures['booked'], 'Sales booked · '.$figures['label'], '#e8ff1f', gated_route('orders.view', 'ops.orders'), $trend['booked'], $trend['labels']],
                ['Billed', (float) $figures['billed'], 'Sales billed · '.$figures['label'], '#7BE0C8', gated_route('invoices.view', 'ops.invoices'), $trend['billed'], $trend['labels']],
                ['Collected', (float) $figures['collected'], 'Collections received · '.$figures['label'], '#9fc0ff', gated_route('accounts.view', 'accounts.receipts'), $trend['collected'], $trend['labels']],
                ['Outstanding', (float) $figures['outstanding'], 'Open receivables', '#ffb45a', gated_route('accounts.view', 'accounts.receivables'), [(float) $figures['outstanding'], (float) $figures['outstanding']], ['', '']],
            ];
        @endphp
        @foreach ($heads as [$title, $value, $cap, $accent, $href, $series, $labels])
            <div class="ta-kpi-slot" wire:key="kpi-{{ $title }}-{{ $period }}">
                <section
                    class="pk"
                    x-data="peakKpi(@js($series), @js(['accent' => $accent, 'value' => $value, 'labels' => $labels]))"
                    x-init="boot()"
                >
                    <canvas data-peak aria-hidden="true"></canvas>
                    <div class="pk-hover"></div>
                    <p class="pk-upd">Live</p>
                    <div class="pk-read" aria-hidden="true"><span data-rv></span><span data-rl></span></div>
                    @if ($href)<a class="pk-link" href="{{ $href }}" aria-label="{{ $title }}"></a>@endif
                    <p class="pk-title">{{ $title }}</p>
                    <div class="pk-num">
                        <div class="pk-val">
                            <span class="pk-dg"><span class="ghost" x-text="fmt(value)"></span><span data-digits></span></span>
                        </div>
                    </div>
                    <p class="pk-cap">{{ $cap }}</p>
                </section>
                @if ($loop->last)
                    <div class="cmd-kpi-period">
                        <x-cmd-period :period="$period" />
                    </div>
                @endif
            </div>
        @endforeach

        <section class="ta-card ta-glass ta-span-12">
            <div class="ta-in">
                <div class="ta-ttl">Headline</div>
                <div class="cmd-mini">
                    @php
                        $minis = [
                            ['Overdue 60+', format_inr($figures['overdue60']), 'Ageing split is below'],
                            ['Pending approvals', number_format($figures['pending']), $figures['escalated'].' escalated'],
                            ['Stock on hand', format_inr($figures['stock_value']), 'Saleable, at cost'],
                            ['Low stock', number_format($figures['low_stock']), 'Below reorder'],
                            ['Near expiry', number_format($figures['near_expiry']), number_format($stock['expired']).' expired'],
                            ['New customers', number_format($figures['new_customers']), $figures['label']],
                            ['Target', $figures['target'].'%', 'Booked against this month'],
                        ];
                    @endphp
                    @foreach ($minis as [$label, $value, $hint])
                        <div>
                            <span>{{ $label }}</span>
                            <b>{{ $value }}</b>
                            <small>{{ $hint }}</small>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section
            class="ta-card ta-glass ta-nw"
            x-data="{
                on: { booked: true, billed: true, collected: true },
                pick: {{ collect($trend['booked'])->keys()->reverse()->first(fn ($i) => ($trend['booked'][$i] + $trend['billed'][$i] + $trend['collected'][$i]) > 0) ?? max(0, count($trend['labels']) - 1) }},
                slice: 'categories',
                labels: @js($trend['labels']),
                booked: @js($trend['booked']),
                billed: @js($trend['billed']),
                collected: @js($trend['collected']),
                slices: @js($sales),
                inr(n) { return '₹' + Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 }); },
                maxBar() {
                    let m = 1;
                    this.labels.forEach((_, i) => {
                        if (this.on.booked) m = Math.max(m, this.booked[i] || 0);
                        if (this.on.billed) m = Math.max(m, this.billed[i] || 0);
                        if (this.on.collected) m = Math.max(m, this.collected[i] || 0);
                    });
                    return m;
                },
                h(n) { const v = Number(n || 0); return v <= 0 ? 0 : Math.max(8, (v / this.maxBar()) * 100); },
                rows() { return this.slices[this.slice] || []; },
                rowMax() { return Math.max(1, ...this.rows().map(r => r.value)); }
            }"
        >
            <div class="ta-in">
                <div class="row">
                    <div class="ta-ttl">Sales</div>
                    <a class="ta-muted" href="{{ route('command.sales-analysis') }}">Open</a>
                </div>
                <div class="cmd-seg">
                    <button type="button" :class="on.booked && 'on'" @click="on.booked = !on.booked"><i style="background:#e8ff1f"></i>Booked</button>
                    <button type="button" :class="on.billed && 'on'" @click="on.billed = !on.billed"><i style="background:#7BE0C8"></i>Billed</button>
                    <button type="button" :class="on.collected && 'on'" @click="on.collected = !on.collected"><i style="background:#9fc0ff"></i>Collected</button>
                </div>
                <div class="cmd-read">
                    <b x-text="labels[pick]"></b>
                    <span x-show="on.booked">Booked <strong x-text="inr(booked[pick])"></strong></span>
                    <span x-show="on.billed">Billed <strong x-text="inr(billed[pick])"></strong></span>
                    <span x-show="on.collected">Collected <strong x-text="inr(collected[pick])"></strong></span>
                </div>
                <div class="cmd-months">
                    <template x-for="(label, i) in labels" :key="label">
                        <button type="button" class="cmd-month" :class="pick === i && 'on'" @click="pick = i">
                            <span class="cmd-month-bars">
                                <i x-show="on.booked && Number(booked[i] || 0) > 0" :style="`height:${h(booked[i])}%;background:#e8ff1f`"></i>
                                <i x-show="on.billed && Number(billed[i] || 0) > 0" :style="`height:${h(billed[i])}%;background:#7BE0C8`"></i>
                                <i x-show="on.collected && Number(collected[i] || 0) > 0" :style="`height:${h(collected[i])}%;background:#9fc0ff`"></i>
                            </span>
                            <small x-text="label"></small>
                        </button>
                    </template>
                </div>
                <div class="cmd-seg" style="margin-top:16px">
                    <button type="button" :class="slice === 'categories' && 'on'" @click="slice = 'categories'">Category</button>
                    <button type="button" :class="slice === 'customers' && 'on'" @click="slice = 'customers'">Customer</button>
                    <button type="button" :class="slice === 'people' && 'on'" @click="slice = 'people'">Salesperson</button>
                    <button type="button" :class="slice === 'territories' && 'on'" @click="slice = 'territories'">Territory</button>
                </div>
                <div class="cmd-rank">
                    <template x-for="row in rows()" :key="row.name">
                        <div class="cmd-rank-row">
                            <b x-text="row.name"></b>
                            <span class="cmd-track"><i :style="`width:${(row.value / rowMax()) * 100}%`"></i></span>
                            <em x-text="inr(row.value)"></em>
                        </div>
                    </template>
                    <div class="ta-muted" x-show="rows().length === 0">Nothing booked in {{ $figures['label'] }}.</div>
                </div>
            </div>
        </section>

        <section
            class="ta-card ta-glass ta-al"
            x-data="{
                bucket: 3,
                who: 'customer',
                labels: @js($ageing['labels']),
                values: @js($ageing['values']),
                colors: ['#7BE0C8', '#e8ff1f', '#ffb45a', '#ff7a8a'],
                keys: ['b0_15', 'b16_30', 'b31_60', 'b60'],
                customers: @js($ageCustomers),
                people: @js($agePeople),
                inr(n) { return '₹' + Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 }); },
                total() { return this.values.reduce((s, n) => s + Number(n || 0), 0); },
                share(i) { const t = this.total(); return t > 0 ? (Number(this.values[i] || 0) / t) * 100 : 25; },
                rows() {
                    const key = this.keys[this.bucket];
                    return (this.who === 'customer' ? this.customers : this.people)
                        .filter(r => Number(r[key] || 0) > 0)
                        .sort((a, b) => b[key] - a[key]);
                }
            }"
        >
            <div class="ta-in">
                <div class="row">
                    <div class="ta-ttl">Collections</div>
                    <a class="ta-muted" href="{{ route('command.collections') }}">Open</a>
                </div>
                <div class="ta-big">{{ $efficiency }}<em>%</em></div>
                <div class="ta-muted">Collected against billed · {{ $figures['label'] }} · {{ $pdc }} cheques in 30 days</div>
                <div class="cmd-stack" style="margin-top:16px">
                    <template x-for="(label, i) in labels" :key="label">
                        <button type="button" :class="bucket === i && 'on'" :style="`flex:${Math.max(share(i), 8)} 1 0; background:${colors[i]}`" @click="bucket = i" :title="label"></button>
                    </template>
                </div>
                <div class="cmd-age-picks">
                    <template x-for="(label, i) in labels" :key="'p'+label">
                        <button type="button" :class="bucket === i && 'on'" @click="bucket = i">
                            <i :style="`background:${colors[i]}`"></i>
                            <span x-text="label"></span>
                            <b x-text="inr(values[i])"></b>
                        </button>
                    </template>
                </div>
                <div class="cmd-seg">
                    <button type="button" :class="who === 'customer' && 'on'" @click="who = 'customer'">By customer</button>
                    <button type="button" :class="who === 'person' && 'on'" @click="who = 'person'">By salesperson</button>
                </div>
                <div class="cmd-rank">
                    <template x-for="row in rows()" :key="row.name">
                        <div class="cmd-rank-row plain">
                            <b x-text="row.name"></b>
                            <em x-text="inr(row[keys[bucket]])"></em>
                        </div>
                    </template>
                    <div class="ta-muted" x-show="rows().length === 0">Nothing in this bucket.</div>
                </div>
            </div>
        </section>

        <section
            class="ta-card ta-glass ta-half"
            x-data="{
                view: 'flow',
                group: 'category',
                inward: {{ (float) $flow['inward'] }},
                outward: {{ (float) $flow['outward'] }},
                categories: @js($stock['by_category']),
                groups: @js($stock['by_group']),
                movers: @js($stock['movers']),
                inr(n) { return '₹' + Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 }); },
                flowMax() { return Math.max(this.inward, this.outward, 1); },
                valueRows() { return this.group === 'category' ? this.categories : this.groups; },
                valueMax() { return Math.max(1, ...this.valueRows().map(r => Number(r.value || 0))); },
                moveMax() { return Math.max(1, ...this.movers.map(r => Number(r.qty || 0))); }
            }"
        >
            <div class="ta-in">
                <div class="row">
                    <div class="ta-ttl">Inventory</div>
                    <a class="ta-muted" href="{{ route('command.inventory') }}">Open</a>
                </div>
                <div class="cmd-seg">
                    <button type="button" :class="view === 'flow' && 'on'" @click="view = 'flow'">Movement</button>
                    <button type="button" :class="view === 'value' && 'on'" @click="view = 'value'">Value</button>
                    <button type="button" :class="view === 'movers' && 'on'" @click="view = 'movers'">Movers</button>
                </div>
                <div class="cmd-stats">
                    <div><span>Low stock</span><b>{{ number_format($stock['low']) }}</b></div>
                    <div><span>Near expiry</span><b>{{ number_format($stock['near']) }}</b></div>
                    <div><span>Expired</span><b>{{ number_format($stock['expired']) }}</b></div>
                    <div><span>Samples</span><b>{{ number_format($stock['samples']) }}</b></div>
                </div>
                <div x-show="view === 'flow'" class="cmd-flow">
                    <div>
                        <span>Inward</span>
                        <b x-text="inward.toLocaleString('en-IN')"></b>
                        <div class="cmd-track tall"><i :style="`width:${(inward / flowMax()) * 100}%;background:#e8ff1f`"></i></div>
                    </div>
                    <div>
                        <span>Outward</span>
                        <b x-text="outward.toLocaleString('en-IN')"></b>
                        <div class="cmd-track tall"><i :style="`width:${(outward / flowMax()) * 100}%;background:#9fc0ff`"></i></div>
                    </div>
                    <p class="ta-muted">This month · variance {{ number_format($flow['variance'], 0) }} from adjustments</p>
                </div>
                <div x-show="view === 'value'">
                    <div class="cmd-seg">
                        <button type="button" :class="group === 'category' && 'on'" @click="group = 'category'">Category</button>
                        <button type="button" :class="group === 'chemical' && 'on'" @click="group = 'chemical'">Chemical group</button>
                    </div>
                    <div class="cmd-rank">
                        <template x-for="row in valueRows()" :key="row.name">
                            <div class="cmd-rank-row">
                                <b x-text="row.name"></b>
                                <span class="cmd-track"><i :style="`width:${(row.value / valueMax()) * 100}%`"></i></span>
                                <em x-text="inr(row.value)"></em>
                            </div>
                        </template>
                        <div class="ta-muted" x-show="valueRows().length === 0">No stock on hand.</div>
                    </div>
                </div>
                <div x-show="view === 'movers'" class="cmd-rank">
                    <template x-for="row in movers" :key="row.name">
                        <div class="cmd-rank-row">
                            <b>
                                <span x-text="row.name"></span>
                                <small x-show="row.reorder > 0 && row.qty < row.reorder">Below reorder</small>
                            </b>
                            <span class="cmd-track"><i :style="`width:${(row.qty / moveMax()) * 100}%`"></i></span>
                            <em x-text="Number(row.qty).toLocaleString('en-IN')"></em>
                        </div>
                    </template>
                    <div class="ta-muted" x-show="movers.length === 0">No stock on hand.</div>
                </div>
            </div>
        </section>

        <section
            class="ta-card ta-glass ta-half"
            x-data="{ pick: 0, people: @js($team) }"
        >
            <div class="ta-in">
                <div class="row">
                    <div class="ta-ttl">Team</div>
                    <a class="ta-muted" href="{{ route('command.performance') }}">Open</a>
                </div>
                <div class="ta-muted" x-show="people.length === 0">No salespeople on the board yet.</div>
                <div class="cmd-team" x-show="people.length">
                    <template x-for="(person, i) in people" :key="person.name">
                        <button type="button" :class="pick === i && 'on'" @click="pick = i">
                            <em x-text="person.rank"></em>
                            <span>
                                <b x-text="person.name"></b>
                                <small x-text="person.booked_pct + '% booked'"></small>
                            </span>
                        </button>
                    </template>
                </div>
                <template x-if="people.length">
                    <div class="cmd-person">
                        <div class="cmd-meter">
                            <div><span>Booked</span><b x-text="'₹' + Number(people[pick].booked).toLocaleString('en-IN', { maximumFractionDigits: 0 })"></b></div>
                            <div class="cmd-track tall"><i :style="`width:${Math.min(people[pick].booked_pct, 100)}%`"></i></div>
                            <small x-text="people[pick].booked_pct + '% of target'"></small>
                        </div>
                        <div class="cmd-meter">
                            <div><span>Collected</span><b x-text="'₹' + Number(people[pick].collected).toLocaleString('en-IN', { maximumFractionDigits: 0 })"></b></div>
                            <div class="cmd-track tall"><i :style="`width:${Math.min(people[pick].collected_pct, 100)}%;background:#7BE0C8`"></i></div>
                            <small x-text="people[pick].collected_pct + '% of target'"></small>
                        </div>
                        <div class="cmd-stats three">
                            <div><span>Visits</span><b x-text="people[pick].visits"></b></div>
                            <div><span>New customers</span><b x-text="people[pick].new_customers"></b></div>
                            <div><span>Conversion</span><b x-text="people[pick].conversion + '%'"></b></div>
                        </div>
                    </div>
                </template>
            </div>
        </section>
    </div>
</section>

<section class="gr-content c360-page">
    <div class="c360-hero">
        <div>
            <div class="c360-hero-top">
                <span class="c360-code">{{ $customer->customer_code }}</span>
                <span class="cust-status tone-{{ $statusTone }}">{{ $statusLabel }}</span>
                @if ($customer->grade)
                    @include('partials.grade-badge', ['customer' => $customer])
                @endif
                @if ($customer->hasBuyerLogin())
                    <span class="cust-status tone-active">Buyer login live</span>
                @endif
            </div>
            <h1 class="c360-hero-title">{{ $customer->name }}</h1>
            <div class="c360-chip-row">
                <div class="c360-chip">
                    <span>City</span>
                    <strong>{{ $customer->city ?: '—' }}</strong>
                </div>
                <div class="c360-chip">
                    <span>GSTIN</span>
                    <strong class="mono">{{ $customer->gstin ?: 'Not on file' }}</strong>
                </div>
                <div class="c360-chip">
                    <span>Owner</span>
                    <strong>{{ $customer->owner?->name ?? '—' }}</strong>
                </div>
                <div class="c360-chip">
                    <span>Contact</span>
                    <strong>{{ $customer->contact_name ?: '—' }}{{ $customer->phone ? ' · '.$customer->phone : '' }}</strong>
                </div>
                <div class="c360-chip">
                    <span>Terms</span>
                    <strong>{{ $customer->paymentTerm?->label ?? ($customer->credit_period_days.'d') }}</strong>
                </div>
            </div>
            @if ($customer->grade)
                <p class="grade-allow">{{ $customer->grade->allowanceLine() }}</p>
            @endif
        </div>
        <div class="c360-actions">
            <a href="{{ route('crm.customers') }}" class="gr-btn" wire:navigate>All customers</a>
            @can('create', App\Models\Visit::class)
                <button type="button" class="gr-btn" onclick="Livewire.dispatch('open-log-visit', { customerId: {{ $customer->id }} })">Log visit</button>
            @endcan
            <a
                href="{{ route('crm.customers.buyer-login', $customer) }}"
                class="gr-btn primary"
                wire:navigate
            >
                {{ $customer->hasBuyerLogin() ? 'Manage buyer login' : 'Create customer login' }}
            </a>
            @can('grade', $customer)
                <livewire:crm.customer-grade-action :customer-id="$customer->id" :key="'grade-360-'.$customer->id" />
            @endcan
            @can('create', App\Models\SalesOrder::class)
                <a href="{{ route('ops.orders.create', ['customer' => $customer->id]) }}" class="gr-btn">New order</a>
            @endcan
        </div>
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="gr-tabs c360-tabs" style="flex-wrap:wrap">
        @foreach ([
            'overview' => 'Overview',
            'profile' => 'Profile',
            'commercial' => 'Commercial',
            'prices' => 'Price List',
            'orders' => 'Orders',
            'invoices' => 'Invoices',
            'samples' => 'Samples',
            'payments' => 'Payments',
            'ledger' => 'Ledger',
            'visits' => 'Visit reports',
            'documents' => 'Documents',
            'audit' => 'Audit',
        ] as $key => $label)
            <button type="button" class="gr-tab {{ $tab === $key ? 'active' : '' }}" wire:click="setTab('{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>

    @if ($tab === 'overview')
        <div class="c360-kpi-grid">
            <div class="c360-kpi">
                <div class="c360-kpi-label">Outstanding</div>
                <div class="c360-kpi-value {{ ($creditSnapshot['invoice_outstanding'] ?? 0) > 0 ? 'is-due' : '' }}">
                    {{ format_inr($creditSnapshot['invoice_outstanding'] ?? 0) }}
                </div>
                <div class="c360-kpi-foot">Exposure (invoices + open orders) {{ format_inr($creditSnapshot['outstanding'] ?? 0) }}</div>
                <div class="c360-kpi-foot">
                    @if (($creditSnapshot['overdue_days'] ?? 0) > 0)
                        Overdue {{ $creditSnapshot['overdue_days'] }}d
                    @else
                        Within terms
                    @endif
                </div>
                <div class="c360-kpi-spark">
                    <x-chart
                        :id="'c360-spark-out-'.$customer->id"
                        type="line"
                        :labels="$trend['labels']"
                        :datasets="[[
                            'label' => 'Booked',
                            'data' => $trend['booked'],
                            'borderColor' => '#d9922b',
                            'backgroundColor' => 'transparent',
                            'borderWidth' => 1.4,
                        ]]"
                        :height="34"
                    />
                </div>
            </div>
            <div class="c360-kpi">
                <div class="c360-kpi-label">Credit available</div>
                <div class="c360-kpi-value {{ ($creditSnapshot['available_credit'] ?? 0) >= 0 ? 'is-ok' : 'is-due' }}">
                    {{ format_inr($creditSnapshot['available_credit'] ?? 0) }}
                </div>
                <div class="c360-kpi-foot">
                    {{ $creditUtil['pct'] }}% of limit used · {{ format_inr($creditSnapshot['credit_limit'] ?? $customer->credit_limit) }}
                </div>
                <div class="c360-kpi-spark">
                    <x-chart
                        :id="'c360-spark-credit-'.$customer->id"
                        type="line"
                        :labels="$trend['labels']"
                        :datasets="[[
                            'label' => 'Collected',
                            'data' => $trend['collected'],
                            'borderColor' => '#4ade80',
                            'backgroundColor' => 'transparent',
                            'borderWidth' => 1.4,
                        ]]"
                        :height="34"
                    />
                </div>
            </div>
            <div class="c360-kpi">
                <div class="c360-kpi-label">Booked · 6 months</div>
                <div class="c360-kpi-value">{{ format_inr($totals['booked_6m'] ?? 0) }}</div>
                <div class="c360-kpi-foot">{{ number_format($openOrderCount) }} open · last {{ $lastOrderAt ? \Illuminate\Support\Carbon::parse($lastOrderAt)->format('d M') : '—' }}</div>
                <div class="c360-kpi-spark">
                    <x-chart
                        :id="'c360-spark-booked-'.$customer->id"
                        type="bar"
                        :labels="$trend['labels']"
                        :datasets="[[
                            'label' => 'Booked',
                            'data' => $trend['booked'],
                            'borderColor' => '#1f7a4c',
                            'backgroundColor' => 'rgba(31,122,76,.45)',
                            'borderWidth' => 0,
                            'borderRadius' => 3,
                        ]]"
                        :height="34"
                    />
                </div>
            </div>
            <div class="c360-kpi">
                <div class="c360-kpi-label">Collected · 6 months</div>
                <div class="c360-kpi-value is-ok">{{ format_inr($totals['collected_6m'] ?? 0) }}</div>
                <div class="c360-kpi-foot">{{ number_format($totals['visit_count'] ?? 0) }} visits in period</div>
                <div class="c360-kpi-spark">
                    <x-chart
                        :id="'c360-spark-collected-'.$customer->id"
                        type="line"
                        :labels="$trend['labels']"
                        :datasets="[[
                            'label' => 'Collected',
                            'data' => $trend['collected'],
                            'borderColor' => '#4a90d9',
                            'backgroundColor' => 'transparent',
                            'borderWidth' => 1.4,
                        ]]"
                        :height="34"
                    />
                </div>
            </div>
        </div>

        <div class="c360-analytics">
            <div class="c360-panel">
                <div class="c360-panel-head">
                    <div>
                        <h2 class="c360-panel-title">Booked vs collected</h2>
                        <p class="c360-panel-sub">Last 6 months · trading momentum for this account</p>
                    </div>
                </div>
                <x-chart
                    :id="'c360-trend-'.$customer->id"
                    type="line"
                    :labels="$trend['labels']"
                    :show-legend="true"
                    :show-y="true"
                    :height="240"
                    :datasets="[
                        [
                            'label' => 'Booked',
                            'data' => $trend['booked'],
                            'borderColor' => '#1f7a4c',
                            'backgroundColor' => 'transparent',
                            'borderWidth' => 2,
                        ],
                        [
                            'label' => 'Collected',
                            'data' => $trend['collected'],
                            'borderColor' => '#4a90d9',
                            'backgroundColor' => 'transparent',
                            'borderWidth' => 2,
                        ],
                    ]"
                />
            </div>

            <div class="c360-panel">
                <div class="c360-panel-head">
                    <div>
                        <h2 class="c360-panel-title">Credit & ageing</h2>
                        <p class="c360-panel-sub">Utilization and open invoice buckets</p>
                    </div>
                </div>
                <x-chart
                    :id="'c360-util-'.$customer->id"
                    type="doughnut"
                    :labels="['Used', 'Available']"
                    :show-legend="false"
                    :height="140"
                    :options="[
                        'cutout' => '72%',
                        'plugins' => ['tooltip' => ['enabled' => true]],
                        'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
                    ]"
                    :datasets="[[
                        'data' => [
                            max(0.01, (float) ($creditUtil['used'] ?? 0)),
                            max(0.01, (float) ($creditUtil['available'] ?? 0)),
                        ],
                        'backgroundColor' => ['rgba(217,146,43,.85)', 'rgba(31,122,76,.75)'],
                        'borderWidth' => 0,
                    ]]"
                />
                <div class="c360-util-legend">
                    <div class="c360-util-row"><span>Used</span><strong>{{ format_inr($creditUtil['used'] ?? 0) }}</strong></div>
                    <div class="c360-util-row"><span>Available</span><strong>{{ format_inr($creditUtil['available'] ?? 0) }}</strong></div>
                    <div class="c360-util-row"><span>Utilization</span><strong>{{ $creditUtil['pct'] ?? 0 }}%</strong></div>
                </div>
                <div style="margin-top:16px">
                    <div class="c360-panel-title" style="margin-bottom:8px">Receivables ageing</div>
                    <x-chart
                        :id="'c360-ageing-'.$customer->id"
                        type="bar"
                        :labels="$ageing['labels']"
                        :show-y="true"
                        :height="120"
                        :datasets="[[
                            'label' => 'Outstanding',
                            'data' => $ageing['values'],
                            'backgroundColor' => [
                                'rgba(31,122,76,.7)',
                                'rgba(74,144,217,.7)',
                                'rgba(217,146,43,.75)',
                                'rgba(220,90,90,.75)',
                            ],
                            'borderWidth' => 0,
                            'borderRadius' => 4,
                        ]]"
                    />
                </div>
            </div>
        </div>

        <div class="c360-layout">
            <div class="c360-panel">
                <div class="c360-panel-head">
                    <div>
                        <h2 class="c360-panel-title">Recent orders</h2>
                        <p class="c360-panel-sub">Latest sales activity on this account</p>
                    </div>
                    <button type="button" class="gr-btn" style="height:30px;font-size:12px" wire:click="setTab('orders')">View all</button>
                </div>
                <div class="gr-table-wrap" style="border:0;border-radius:0">
                    <table class="gr-table">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($overviewOrders as $order)
                                <tr>
                                    <td class="gr-mono">
                                        <a href="{{ route('ops.orders.show', $order) }}" style="color:var(--green-light)">{{ $order->so_number }}</a>
                                    </td>
                                    <td>{{ $order->order_date?->format('d M Y') }}</td>
                                    <td>
                                        <span class="gr-pill {{ $order->status === \App\Enums\SalesOrderStatus::PENDING_APPROVAL ? 'warn' : ($order->status === \App\Enums\SalesOrderStatus::CANCELLED ? 'danger' : '') }}">
                                            {{ $order->status?->value }}
                                        </span>
                                    </td>
                                    <td class="gr-mono">{{ format_inr($order->grand_total) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="c360-empty">No orders yet for this customer.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="c360-panel">
                <div class="c360-panel-head">
                    <div>
                        <h2 class="c360-panel-title">Recent activity</h2>
                        <p class="c360-panel-sub">Visits, orders, payments</p>
                    </div>
                </div>
                <ul class="c360-activity">
                    @forelse ($activity as $item)
                        <li>
                            <i class="c360-activity-dot {{ ($item['tone'] ?? '') === 'amber' ? 'is-amber' : '' }}"></i>
                            <div>
                                <strong>{{ $item['title'] }}</strong>
                                <span>{{ $item['meta'] }}</span>
                            </div>
                        </li>
                    @empty
                        <li>
                            <i class="c360-activity-dot"></i>
                            <div>
                                <strong>No recent activity</strong>
                                <span>Visits, orders, and payments will show here.</span>
                            </div>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    @endif

    @if ($tab === 'profile')
        <div class="gr-grid-2-1">
            <div class="gr-card" style="display:grid;gap:10px">
                <div class="gr-kpi-label">Profile</div>
                <div><span class="gr-quiet">Address</span><div>{{ $customer->address }}</div></div>
                <div class="gr-row" style="flex-wrap:wrap">
                    <div><span class="gr-quiet">Contact</span><div>{{ $customer->contact_name }}</div></div>
                    <div><span class="gr-quiet">Phone</span><div>{{ $customer->phone }}</div></div>
                    <div><span class="gr-quiet">Email</span><div>{{ $customer->email ?: '—' }}</div></div>
                </div>
                <div class="gr-row" style="flex-wrap:wrap">
                    <div><span class="gr-quiet">PAN</span><div class="gr-mono">{{ $customer->pan ?: '—' }}</div></div>
                    <div><span class="gr-quiet">MSME</span><div>{{ $customer->msme_no ?: '—' }}</div></div>
                    <div><span class="gr-quiet">State</span><div>{{ $customer->state_code }}</div></div>
                </div>
            </div>
            <div class="gr-card">
                <div class="gr-kpi-label">Bank</div>
                <div style="margin-top:10px;font-size:13px">
                    <div>{{ $customer->bank_details['bank_name'] ?? '—' }}</div>
                    <div class="gr-mono">{{ $customer->bank_details['account_no'] ?? '' }}</div>
                    <div class="gr-muted">{{ $customer->bank_details['ifsc'] ?? '' }}</div>
                </div>
            </div>
        </div>
    @endif

    @if ($tab === 'commercial')
        <div class="gr-card">
            <div class="gr-between" style="margin-bottom:14px">
                <div class="gr-kpi-label">Commercial terms</div>
                @can('update', $customer)
                    <button type="button" class="gr-btn" wire:click="openCreditModal">Request credit change</button>
                @endcan
            </div>
            <div class="gr-grid-3">
                <div><div class="gr-kpi-label">Credit limit</div><div class="gr-kpi-value" style="font-size:24px">{{ format_inr($customer->credit_limit) }}</div></div>
                <div><div class="gr-kpi-label">Credit period</div><div class="gr-kpi-value" style="font-size:24px">{{ $customer->credit_period_days }}d</div></div>
                <div><div class="gr-kpi-label">Payment term</div><div class="gr-kpi-value" style="font-size:18px">{{ $customer->paymentTerm?->label }}</div></div>
            </div>
            @if ($creditWaiting->isNotEmpty())
                <div class="gr-flash" style="margin-top:14px">
                    Sent for approval. Waiting.
                    @foreach ($creditWaiting as $request)
                        @php
                            $asked = $request->payload ?? [];
                            $nowLimit = (float) ($request->context_snapshot['current_credit_limit'] ?? $customer->credit_limit);
                            $nowDays = (int) ($request->context_snapshot['current_credit_period_days'] ?? $customer->credit_period_days);
                            $askedTerm = $terms->firstWhere('id', (int) ($asked['payment_term_id'] ?? 0));
                        @endphp
                        <div style="margin-top:8px">
                            Limit {{ format_inr($nowLimit) }} → {{ format_inr($asked['credit_limit'] ?? 0) }}
                            · Period {{ $nowDays }}d → {{ $asked['credit_period_days'] ?? 0 }}d
                            @if ($askedTerm)
                                · Term {{ $askedTerm->label }}
                            @endif
                            · {{ $request->status === \App\Enums\ApprovalStatus::PENDING_L2 ? 'With management' : 'With sales head' }}
                            @can('view', $request)
                                · <a href="{{ route('command.approvals.show', $request) }}" style="color:inherit">Open approval</a>
                            @endcan
                        </div>
                    @endforeach
                </div>
            @else
                <p class="gr-muted" style="font-size:12px;margin:14px 0 0">A change to the limit or period is sent for approval. These figures stay until it is approved.</p>
            @endif
        </div>
    @endif

    @if ($tab === 'prices')
        @php $mode = $customer->price_mode ?: 'master'; @endphp
        <div class="pl-scopes">
            @can('update', $customer)
                <button type="button" class="{{ $mode === 'master' ? 'on' : '' }}" wire:click="setPriceMode('master')" @if($mode !== 'master') wire:confirm="Change it to the master rate?" @endif>Master rate</button>
                <button type="button" class="{{ $mode === 'master_custom' ? 'on' : '' }}" wire:click="setPriceMode('master_custom')" @if($mode !== 'master_custom') wire:confirm="Change it to Master + custom?" @endif>Master + custom</button>
                <button type="button" class="{{ $mode === 'custom' ? 'on' : '' }}" wire:click="setPriceMode('custom')" @if($mode !== 'custom') wire:confirm="Are you sure you want to shift to Custom?" @endif>Custom rate</button>
            @else
                <span class="pl-badge ok">
                    @if ($mode === 'custom') Custom rate
                    @elseif ($mode === 'master_custom') Master + custom
                    @else Master rate
                    @endif
                </span>
            @endcan
            <label class="pl-cat">
                <span>Category</span>
                <select wire:change="setPriceCategory($event.target.value)">
                    <option value="">All ({{ $priceCategories->sum('products_count') }})</option>
                    @foreach ($priceCategories as $cat)
                        @if ($cat->products_count > 0)
                            <option value="{{ $cat->id }}" @selected((string) $priceCategory === (string) $cat->id)>{{ $cat->name }} ({{ $cat->products_count }})</option>
                        @endif
                    @endforeach
                </select>
            </label>
            <label class="pl-search">
                <i data-lucide="search"></i>
                <input placeholder="Search code or name" wire:model.live.debounce.300ms="priceSearch">
            </label>
        </div>
        <div class="pl-grid">
            @forelse ($prices as $product)
                @php
                    $bundle = $rateByProduct->get($product->id) ?? ['active' => null, 'pending' => null];
                    $activeLine = $bundle['active'] ?? null;
                    $pendingLine = $bundle['pending'] ?? null;
                    $usesCustom = $mode !== 'master' && $activeLine;
                    $shown = $usesCustom ? $activeLine->special_rate : $product->standard_price;
                @endphp
                <article class="pl-card {{ (float) $product->standard_price > 0 ? 'is-priced' : 'needs-price' }}">
                    <div class="pl-card-top">
                        <div>
                            <div class="pl-code">{{ $product->item_code ?: '—' }}</div>
                            <div class="pl-sub">{{ $product->category?->name ?: 'Uncategorised' }} · {{ $product->name }}</div>
                        </div>
                        <span class="pl-badge {{ $pendingLine ? 'attn' : ($usesCustom ? 'ok' : '') }}">
                            @if ($pendingLine) Waiting
                            @elseif ($usesCustom) Custom
                            @else Master
                            @endif
                        </span>
                    </div>
                    <div class="pl-unit">Unit · <b>{{ $product->uom ?: '—' }}</b></div>
                    <div class="pl-preview {{ (float) $shown > 0 ? 'is-set' : 'is-empty' }}">
                        <b>{{ (float) $shown > 0 ? format_inr($shown) : '—' }}</b>
                        <span>{{ $usesCustom ? 'Current rate' : 'Master rate' }}</span>
                    </div>
                    <div class="pl-chips">
                        <span>Master {{ format_inr($product->standard_price) }}</span>
                        <span>Floor {{ format_inr($product->floor_price) }}</span>
                        @if ($pendingLine)
                            <span>Requested {{ format_inr($pendingLine->special_rate) }}</span>
                        @endif
                    </div>
                    <div class="pl-foot">
                        <span>{{ $pendingLine ? 'Keeps this rate until the change is approved' : ($usesCustom ? 'Custom line' : 'Uses the master rate') }}</span>
                        @can('update', $customer)
                            <button type="button" class="gr-btn sm primary" wire:click="openProductRate({{ $product->id }})">Set price</button>
                        @endcan
                    </div>
                </article>
            @empty
                <div class="pl-empty">No products match this view.</div>
            @endforelse
        </div>
        @if ($prices instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <div class="pl-bottom">
                <x-data-table-pagination :paginator="$prices" />
            </div>
        @endif
    @endif

    @if ($tab === 'orders')
        <div class="gr-between" style="margin-bottom:12px">
            <div class="gr-kpi-label">Orders</div>
            @can('create', App\Models\SalesOrder::class)
                <a href="{{ route('ops.orders.create', ['customer' => $customer->id]) }}" class="gr-btn primary">+ New Order</a>
            @endcan
        </div>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>SO #</th>
                        <th>Date</th>
                        <th>Progress</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th>Owner</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td class="gr-mono"><a href="{{ route('ops.orders.show', $order) }}" style="color:var(--green-light)">{{ $order->so_number }}</a></td>
                            <td>{{ $order->order_date?->format('d M Y') }}</td>
                            <td><x-order-stepper :order="$order" /></td>
                            <td><span class="gr-pill {{ $order->status === \App\Enums\SalesOrderStatus::PENDING_APPROVAL ? 'warn' : ($order->status === \App\Enums\SalesOrderStatus::CANCELLED ? 'danger' : '') }}">{{ $order->status?->value }}</span></td>
                            <td class="gr-mono">{{ format_inr($order->grand_total) }}</td>
                            <td>{{ $order->owner?->name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="gr-muted">No orders for this customer.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($orders instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <x-data-table-pagination :paginator="$orders" />
        @endif
    @endif

    @if ($tab === 'invoices')
        <div class="gr-kpi-label" style="margin-bottom:12px">Invoices</div>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Number</th>
                        <th>Date</th>
                        <th>Due</th>
                        <th>Total</th>
                        <th>Progress</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        @php $pct = $invoice->paymentProgressPct(); @endphp
                        <tr>
                            <td class="gr-mono">
                                @if (auth()->user()?->can('invoices.view'))
                                    <a href="{{ route('ops.invoices.show', $invoice) }}" style="color:var(--green-light)">{{ $invoice->invoice_number }}</a>
                                @else
                                    {{ $invoice->invoice_number }}
                                @endif
                            </td>
                            <td>{{ $invoice->invoice_date?->format('d M Y') }}</td>
                            <td class="gr-mono {{ $invoice->is_overdue ? 'gr-negative' : '' }}">{{ $invoice->due_date?->format('d M Y') }}</td>
                            <td class="gr-mono">{{ format_inr($invoice->grand_total) }}</td>
                            <td style="min-width:100px">
                                <div class="gr-progress" style="height:6px"><span style="width:{{ $pct }}%"></span></div>
                            </td>
                            <td><span class="gr-pill {{ $invoice->display_status === \App\Enums\InvoiceStatus::OVERDUE ? 'danger' : ($invoice->display_status === \App\Enums\InvoiceStatus::PAID ? '' : 'warn') }}">{{ $invoice->display_status->value }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="gr-muted">No invoices for this customer.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($invoices instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <x-data-table-pagination :paginator="$invoices" />
        @endif
    @endif

    @if ($tab === 'samples')
        @php $customerSamples = \App\Models\Sample::query()->where('customer_id', $customer->id)->with('versions')->latest()->get(); @endphp
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Sample</th>
                        <th>Product</th>
                        <th>Version</th>
                        <th>Status</th>
                        <th>Latest result</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customerSamples as $sample)
                        <tr>
                            <td class="gr-mono">{{ $sample->sample_no }}</td>
                            <td>{{ $sample->product_name }}</td>
                            <td>{{ $sample->version_label }}</td>
                            <td>{{ str_replace('_', ' ', $sample->status) }}</td>
                            <td>{{ $sample->result ?: ($sample->versions->last()?->result ?: '—') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="gr-muted">No samples for this customer.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($tab === 'payments')
        <div class="gr-kpi-label" style="margin-bottom:12px">Payments</div>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>Date</th>
                        <th>Mode</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $r)
                        <tr>
                            <td class="gr-mono">{{ $r->receipt_number }}</td>
                            <td>{{ $r->receipt_date?->format('d M Y') }}</td>
                            <td><span class="gr-pill info">{{ $r->mode?->value }}</span></td>
                            <td class="gr-mono">{{ format_inr($r->amount) }}</td>
                            <td><span class="gr-pill {{ $r->status === \App\Enums\PaymentReceiptStatus::BOUNCED ? 'danger' : ($r->status === \App\Enums\PaymentReceiptStatus::PENDING_PDC ? 'warn' : '') }}">{{ $r->status?->value }}</span></td>
                            <td>{{ $r->recordedBy?->name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="gr-muted">No receipts for this customer.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <x-data-table-pagination :paginator="$payments" />
        @endif
        @if ($customer->bounced_count > 0)
            <p class="gr-muted" style="font-size:12px;margin-top:10px">Bounced cheques on record: <strong class="gr-negative">{{ $customer->bounced_count }}</strong></p>
        @endif
    @endif

    @if ($tab === 'ledger')
        <div class="gr-between" style="margin-bottom:12px">
            <div class="gr-kpi-label">Ledger</div>
            <button type="button" class="gr-btn" wire:click="exportLedgerCsv">Export CSV</button>
        </div>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Reference</th>
                        <th>Debit</th>
                        <th>Credit</th>
                        <th>Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ledger as $row)
                        <tr>
                            <td class="gr-mono">{{ $row['date'] ? \Illuminate\Support\Carbon::parse($row['date'])->format('d M Y') : '—' }}</td>
                            <td><span class="gr-pill">{{ $row['type'] }}</span></td>
                            <td class="gr-mono" style="font-size:12px">{{ $row['ref'] }}</td>
                            <td class="gr-mono">{{ $row['debit'] > 0 ? format_inr($row['debit']) : '—' }}</td>
                            <td class="gr-mono">{{ $row['credit'] > 0 ? format_inr($row['credit']) : '—' }}</td>
                            <td class="gr-mono" style="font-weight:600">{{ format_inr($row['balance']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="gr-muted">No ledger activity.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($tab === 'visits')
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>By</th>
                        <th>Type</th>
                        <th>Outcome</th>
                        <th>Response</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($visits as $visit)
                        <tr>
                            <td class="gr-muted">{{ $visit->visit_date?->timezone('Asia/Kolkata')->format('d M Y H:i') }}</td>
                            <td>{{ $visit->by?->name }}</td>
                            <td><span class="gr-pill info">{{ $visit->visit_type?->value }}</span></td>
                            <td>{{ $visit->outcome?->value }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($visit->customer_response, 80) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="gr-muted">No visits yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($visits instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <x-data-table-pagination :paginator="$visits" />
        @endif
    @endif

    @if ($tab === 'documents')
        <div class="gr-grid-3">
            @foreach (['gst_cert' => 'GST certificate', 'pan' => 'PAN', 'cheque_leaf' => 'Cheque leaf'] as $key => $label)
                <div class="gr-card">
                    <div class="gr-kpi-label">{{ $label }}</div>
                    @if ($docs[$key] ?? null)
                        <a href="{{ $docs[$key]->getUrl() }}" target="_blank" class="gr-btn" style="margin-top:12px">Open file</a>
                        <div class="gr-quiet" style="font-size:11px;margin-top:8px">{{ $docs[$key]->file_name }}</div>
                    @else
                        <p class="gr-muted" style="margin:12px 0 0;font-size:13px">Not uploaded</p>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if ($tab === 'audit')
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Entity</th>
                        <th>Diff</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($audits as $log)
                        <tr>
                            <td class="gr-muted">{{ $log->created_at?->timezone('Asia/Kolkata')->format('d M Y H:i') }}</td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td><span class="gr-pill">{{ $log->action }}</span></td>
                            <td class="gr-mono" style="font-size:11px">{{ class_basename($log->entity_type) }}#{{ $log->entity_id }}</td>
                            <td style="font-size:11px">
                                @foreach (collect(array_unique(array_merge(array_keys($log->before ?? []), array_keys($log->after ?? []))))->take(5) as $key)
                                    <div>{{ $key }}: <span class="gr-negative">{{ is_scalar($log->before[$key] ?? null) ? ($log->before[$key] ?? '∅') : '…' }}</span> → <span class="gr-positive">{{ is_scalar($log->after[$key] ?? null) ? ($log->after[$key] ?? '∅') : '…' }}</span></div>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="gr-muted">No audit entries.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($audits instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <x-data-table-pagination :paginator="$audits" />
        @endif
    @endif

@if ($showCreditModal)
    @teleport('body')
    <div class="gr-modal-backdrop" wire:click.self="$set('showCreditModal', false)">
        <div class="gr-modal" wire:click.stop>
            <div class="gr-modal-head">
                <strong>Request credit change</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('showCreditModal', false)"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-modal-body" style="display:grid;gap:12px">
                <div class="gr-risk-strip">This submits a credit approval. The current limit and period stay until it is approved.</div>
                <div><label class="gr-label">Credit limit</label><input class="gr-input" type="number" step="0.01" wire:model="creditForm.credit_limit"></div>
                <div><label class="gr-label">Credit period (days)</label><input class="gr-input" type="number" wire:model="creditForm.credit_period_days"></div>
                <div>
                    <label class="gr-label">Payment term</label>
                    <select class="gr-input" wire:model="creditForm.payment_term_id">
                        @foreach ($terms as $term)
                            <option value="{{ $term->id }}">{{ $term->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="gr-label">Note</label><textarea class="gr-input" wire:model="creditForm.note"></textarea></div>
                @error('credit_limit') <div class="gr-error">{{ $message }}</div> @enderror
                @error('credit_period_days') <div class="gr-error">{{ $message }}</div> @enderror
                @error('payment_term_id') <div class="gr-error">{{ $message }}</div> @enderror
            </div>
            <div class="gr-modal-foot">
                <button type="button" class="gr-btn" wire:click="$set('showCreditModal', false)">Cancel</button>
                <button type="button" class="gr-btn primary" wire:click="submitCreditChange">Submit for approval</button>
            </div>
        </div>
    </div>
    @endteleport
@endif

@if ($showRateModal)
    <div class="gr-modal-backdrop" wire:click.self="$set('showRateModal', false)">
        <div class="gr-modal">
            <div class="gr-modal-head">
                <div>
                    <strong>Set rate</strong>
                    <p>This goes to approval before it is used on orders.</p>
                </div>
                <button type="button" class="gr-icon-btn" wire:click="$set('showRateModal', false)"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-modal-body">
                @php $rateProduct = collect($products)->firstWhere('id', (int) ($rateForm['product_id'] ?? 0)); @endphp
                @if ($rateProduct)
                    <p class="pl-modal-kicker">{{ $rateProduct->item_code }} · {{ $rateProduct->name }}</p>
                @endif
                <div class="pl-modal-grid">
                    @unless ($rateProduct)
                        <label class="span-2">
                            <span>Product</span>
                            <select class="gr-input" wire:model="rateForm.product_id">
                                <option value="">Select…</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->item_code }} — {{ $product->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endunless
                    <label>
                        <span>Rate</span>
                        <div class="pl-rupee"><b>₹</b><input type="number" step="0.01" min="0" wire:model="rateForm.special_rate"></div>
                    </label>
                    <label>
                        <span>Master / floor</span>
                        <input class="gr-input" readonly value="{{ $rateProduct ? format_inr($rateProduct->standard_price).' / '.format_inr($rateProduct->floor_price) : '—' }}">
                    </label>
                    <label>
                        <span>Valid from</span>
                        <input class="gr-input" type="date" wire:model="rateForm.valid_from">
                    </label>
                    <label>
                        <span>Valid till</span>
                        <input class="gr-input" type="date" wire:model="rateForm.valid_to">
                    </label>
                </div>
                @error('product_id') <div class="gr-error">{{ $message }}</div> @enderror
                @error('special_rate') <div class="gr-error">{{ $message }}</div> @enderror
            </div>
            <div class="gr-modal-foot">
                <button type="button" class="gr-btn" wire:click="$set('showRateModal', false)">Cancel</button>
                <button type="button" class="gr-btn primary" wire:click="submitSpecialRate">Submit for approval</button>
            </div>
        </div>
    </div>
@endif

@if ($showBuyerLoginModal)
    <div class="gr-modal-backdrop" wire:click.self="$set('showBuyerLoginModal', false)">
        <div class="gr-modal">
            <div class="gr-modal-head">
                <strong>{{ $customer->hasBuyerLogin() ? 'Reset buyer password' : 'Create customer login' }}</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('showBuyerLoginModal', false)"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-modal-body" style="display:grid;gap:12px">
                <div class="gr-risk-strip">
                    Buyer signs in at <a href="{{ url('/buyer/login') }}" target="_blank" style="color:var(--green-light)">{{ url('/buyer/login') }}</a>
                    with this customer code and password.
                </div>
                <div>
                    <label class="gr-label">Customer code (username)</label>
                    <input class="gr-input" type="text" value="{{ $customer->customer_code }}" readonly>
                </div>
                <div>
                    <label class="gr-label">Password</label>
                    <input class="gr-input" type="password" wire:model="buyerLoginForm.password" autocomplete="new-password">
                    @error('password') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="gr-label">Confirm password</label>
                    <input class="gr-input" type="password" wire:model="buyerLoginForm.password_confirmation" autocomplete="new-password">
                    @error('password_confirmation') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="gr-modal-foot">
                <button type="button" class="gr-btn" wire:click="$set('showBuyerLoginModal', false)">Cancel</button>
                <button type="button" class="gr-btn primary" wire:click="saveBuyerLogin">
                    {{ $customer->hasBuyerLogin() ? 'Update password' : 'Save & enable login' }}
                </button>
            </div>
        </div>
    </div>
@endif
</section>

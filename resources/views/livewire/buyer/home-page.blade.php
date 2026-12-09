<section class="buyer-page buyer-home">
    <div class="buyer-home-hero">
        <div>
            <p class="buyer-eyebrow">Account dashboard</p>
            <h1 class="buyer-title">{{ $buyer->name }}</h1>
            <p class="buyer-sub">
                <span class="gr-mono">{{ $buyer->customer_code }}</span>
                · Credit {{ format_inr($snapshot['credit_limit'] ?? 0) }}
                · {{ $buyer->paymentTerm?->label ?? (($buyer->credit_period_days ?? 0).'d terms') }}
            </p>
        </div>
        <div class="buyer-home-hero-actions">
            <a href="{{ route('buyer.products') }}" class="gr-btn" wire:navigate>Product list</a>
            <a href="{{ route('buyer.orders.create') }}" class="gr-btn primary" wire:navigate>Place new order</a>
        </div>
    </div>

    <div class="buyer-kpi-grid buyer-kpi-grid--home">
        <div class="buyer-kpi">
            <span>Open orders</span>
            <strong>{{ number_format($openOrders) }}</strong>
            <em>{{ number_format($pendingApproval) }} awaiting approval</em>
        </div>
        <div class="buyer-kpi">
            <span>Outstanding</span>
            <strong class="{{ ($snapshot['invoice_outstanding'] ?? 0) > 0 ? 'is-due' : '' }}">{{ format_inr($snapshot['invoice_outstanding'] ?? 0) }}</strong>
            <em>Open invoices</em>
        </div>
        <div class="buyer-kpi">
            <span>Credit available</span>
            <strong class="is-ok">{{ format_inr($snapshot['available_credit'] ?? 0) }}</strong>
            <em>{{ $utilPct }}% of limit used</em>
        </div>
        <div class="buyer-kpi">
            <span>Booked · 6 months</span>
            <strong>{{ format_inr($booked6m) }}</strong>
            <em>Collected {{ format_inr($collected6m) }}</em>
        </div>
    </div>

    <div class="buyer-home-analytics">
        <div class="buyer-panel">
            <div class="buyer-panel-head">
                <div>
                    <h2>Booked vs collected</h2>
                    <p class="buyer-panel-sub">Last 6 months on your account</p>
                </div>
            </div>
            <x-chart
                :id="'buyer-trend-'.$buyer->id"
                type="line"
                :labels="$trendLabels"
                :show-legend="true"
                :show-y="true"
                :height="260"
                :datasets="[
                    [
                        'label' => 'Booked',
                        'data' => $booked,
                        'borderColor' => '#1f7a4c',
                        'backgroundColor' => 'transparent',
                        'borderWidth' => 2,
                    ],
                    [
                        'label' => 'Collected',
                        'data' => $collected,
                        'borderColor' => '#4a90d9',
                        'backgroundColor' => 'transparent',
                        'borderWidth' => 2,
                    ],
                ]"
            />
        </div>

        <div class="buyer-panel">
            <div class="buyer-panel-head">
                <div>
                    <h2>Credit utilization</h2>
                    <p class="buyer-panel-sub">Used vs still available</p>
                </div>
            </div>
            <x-chart
                :id="'buyer-util-'.$buyer->id"
                type="doughnut"
                :labels="['Used', 'Available']"
                :show-legend="false"
                :height="170"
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
            <div class="buyer-util-legend">
                <div><span>Used</span><strong>{{ format_inr($creditUtil['used'] ?? 0) }}</strong></div>
                <div><span>Available</span><strong>{{ format_inr($creditUtil['available'] ?? 0) }}</strong></div>
                <div><span>Utilization</span><strong>{{ $utilPct }}%</strong></div>
            </div>

            <div class="buyer-mini-actions">
                <a href="{{ route('buyer.orders') }}" class="buyer-mini-link" wire:navigate>All orders</a>
                <a href="{{ route('buyer.outstanding') }}" class="buyer-mini-link" wire:navigate>Outstanding</a>
                <a href="{{ route('buyer.products') }}" class="buyer-mini-link" wire:navigate>Products</a>
            </div>
        </div>
    </div>

    <div class="buyer-home-split">
        <div class="buyer-panel">
            <div class="buyer-panel-head">
                <div>
                    <h2>Recent orders</h2>
                    <p class="buyer-panel-sub">Latest activity on your book</p>
                </div>
                <a href="{{ route('buyer.orders') }}" class="gr-btn" style="height:30px;font-size:12px" wire:navigate>View all</a>
            </div>
            <div class="gr-table-wrap" style="border:0">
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
                        @forelse ($recentOrders as $order)
                            <tr>
                                <td class="gr-mono" style="color:var(--green-light)">{{ $order->so_number }}</td>
                                <td>{{ $order->order_date?->format('d M Y') }}</td>
                                <td>
                                    <span class="gr-pill {{ $order->status === \App\Enums\SalesOrderStatus::PENDING_APPROVAL ? 'warn' : ($order->status === \App\Enums\SalesOrderStatus::CANCELLED ? 'danger' : '') }}">
                                        {{ str_replace('_', ' ', $order->status?->value ?? '') }}
                                    </span>
                                </td>
                                <td class="gr-mono">{{ format_inr($order->grand_total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="buyer-empty">No orders yet. Place your first order to get started.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="buyer-panel">
            <div class="buyer-panel-head">
                <div>
                    <h2>Open invoices</h2>
                    <p class="buyer-panel-sub">Amounts still due</p>
                </div>
                <a href="{{ route('buyer.outstanding') }}" class="gr-btn" style="height:30px;font-size:12px" wire:navigate>Ledger</a>
            </div>
            <div class="gr-table-wrap" style="border:0">
                <table class="gr-table">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Due</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($openInvoices as $invoice)
                            <tr>
                                <td class="gr-mono">{{ $invoice->invoice_number }}</td>
                                <td class="gr-mono {{ $invoice->is_overdue ? 'gr-negative' : '' }}">{{ $invoice->due_date?->format('d M Y') }}</td>
                                <td class="gr-mono">{{ format_inr($invoice->grand_total) }}</td>
                                <td><span class="gr-pill {{ $invoice->display_status === \App\Enums\InvoiceStatus::OVERDUE ? 'danger' : 'warn' }}">{{ $invoice->display_status->value }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="buyer-empty">No open invoices. You’re clear.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

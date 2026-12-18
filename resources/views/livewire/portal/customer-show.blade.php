<section class="portal-pad">
    <div class="gr-between" style="margin-bottom:12px;align-items:flex-start">
        <div>
            <div class="gr-mono gr-quiet">{{ $customer->customer_code }} · {{ $customer->in_main_book ? 'Customer' : 'CRM customer' }}</div>
            <h1 class="gr-heading" style="font-size:22px;margin:4px 0">{{ $customer->name }}</h1>
            <p class="gr-subheading" style="margin:0">{{ $customer->city }} @include('partials.grade-badge', ['customer' => $customer])</p>
            @if ($customer->grade)
                <p class="grade-allow">{{ $customer->grade->allowanceLine() }}</p>
            @endif
        </div>
        <a href="{{ route('portal.customers') }}" class="gr-btn">Back</a>
    </div>

    <div class="inv-kpis" style="grid-template-columns:repeat(2,minmax(0,1fr))">
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Outstanding</div><div class="gr-kpi-value">{{ format_inr($outstanding) }}</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Overdue</div><div class="gr-kpi-value">{{ format_inr($overdue) }}</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Last visit</div><div class="gr-kpi-value" style="font-size:18px">{{ $lastVisit?->visit_date?->timezone('Asia/Kolkata')->format('d M') ?: '—' }}</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Last order</div><div class="gr-kpi-value" style="font-size:18px">{{ $lastOrder?->order_date?->format('d M') ?: '—' }}</div></div>
    </div>

    <div class="portal-exist-actions">
        @can('create', App\Models\SalesOrder::class)
            @if ($customer->canPlaceOrder())
            <a href="{{ route('portal.orders.create', ['customer' => $customer->id]) }}" class="portal-exist-action" wire:navigate>
                <span class="portal-exist-action-icon"><i data-lucide="package"></i></span>
                <span class="portal-exist-action-text">
                    <strong>New order</strong>
                    <small>{{ $customer->in_main_book ? 'Select items or upload a paper order' : '100% advance only' }}</small>
                </span>
            </a>
            @endif
        @endcan
        <a href="{{ route('portal.customers.collect', $customer) }}" class="portal-exist-action" wire:navigate>
            <span class="portal-exist-action-icon"><i data-lucide="wallet-cards"></i></span>
            <span class="portal-exist-action-text">
                <strong>Collect payment</strong>
                <small>Against a running order</small>
            </span>
        </a>
        @can('create', App\Models\Visit::class)
            <a href="{{ route('portal.customers.relationship', $customer) }}" class="portal-exist-action" wire:navigate>
                <span class="portal-exist-action-icon"><i data-lucide="message-circle"></i></span>
                <span class="portal-exist-action-text">
                    <strong>Relationship visit</strong>
                    <small>Check-in / follow-up only</small>
                </span>
            </a>
        @endcan
    </div>

    <div class="gr-tabs" style="overflow-x:auto;flex-wrap:nowrap">
        @foreach (['profile'=>'Profile','prices'=>'Prices','orders'=>'Orders','invoices'=>'Invoices','visits'=>'Visits'] as $key => $label)
            <button type="button" class="gr-tab {{ $tab === $key ? 'active' : '' }}" wire:click="setTab('{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>

    @if ($tab === 'profile')
        <div class="gr-card" style="display:grid;gap:10px">
            <div><span class="gr-quiet">Address</span><div>{{ $customer->address }}</div></div>
            <div class="gr-row" style="flex-wrap:wrap">
                <div><span class="gr-quiet">Contact</span><div>{{ $customer->contact_name }}</div></div>
                <div><span class="gr-quiet">Phone</span><div>{{ $customer->phone }}</div></div>
            </div>
            <div class="gr-row" style="flex-wrap:wrap">
                <div><span class="gr-quiet">Credit limit</span><div>{{ format_inr($customer->credit_limit) }}</div></div>
                <div><span class="gr-quiet">Period</span><div>{{ $customer->credit_period_days }}d</div></div>
                <div><span class="gr-quiet">Term</span><div>{{ $customer->paymentTerm?->label }}</div></div>
            </div>
            <p class="gr-muted" style="font-size:11px;margin:0">Credit terms are read-only here. Request changes via your Sales Head.</p>
        </div>
    @endif

    @if ($tab === 'prices')
        <div class="portal-list">
            @forelse ($prices as $price)
                <div class="gr-card">
                    <div style="font-weight:600">{{ $price->product?->name }}</div>
                    <div class="gr-mono gr-quiet">{{ $price->product?->item_code }}</div>
                    <div style="margin-top:8px">Special {{ format_inr($price->special_rate) }} <span class="gr-quiet">(std {{ format_inr($price->product?->standard_price) }})</span></div>
                </div>
            @empty
                <div class="gr-card gr-muted">No active special rates.</div>
            @endforelse
        </div>
        @if ($prices instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <x-data-table-pagination :paginator="$prices" />
        @endif
    @endif

    @if ($tab === 'orders')
        <div class="portal-list">
            @forelse ($orders as $order)
                <a href="{{ route('portal.orders.show', $order) }}" class="portal-card-link">
                    <div class="gr-between">
                        <span class="gr-mono">{{ $order->so_number }}</span>
                        <span class="gr-pill">{{ $order->status?->value }}</span>
                    </div>
                    <div class="gr-between" style="margin-top:8px">
                        <x-order-stepper :order="$order" />
                        <span class="gr-mono">{{ format_inr($order->grand_total) }}</span>
                    </div>
                </a>
            @empty
                <div class="gr-card gr-muted">No orders.</div>
            @endforelse
        </div>
        @if ($orders instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <x-data-table-pagination :paginator="$orders" />
        @endif
    @endif

    @if ($tab === 'invoices')
        <div class="portal-list">
            @forelse ($invoices as $invoice)
                <a href="{{ route('ops.invoices.show', $invoice) }}" class="portal-card-link">
                    <div class="gr-between">
                        <span class="gr-mono">{{ $invoice->invoice_number }}</span>
                        <span class="gr-pill {{ $invoice->display_status === \App\Enums\InvoiceStatus::PAID ? '' : ($invoice->display_status === \App\Enums\InvoiceStatus::OVERDUE ? 'danger' : 'warn') }}">{{ $invoice->display_status->value }}</span>
                    </div>
                    <div class="gr-between" style="margin-top:8px;font-size:13px">
                        <span>{{ $invoice->invoice_date?->format('d M Y') }}</span>
                        <span class="gr-mono">{{ format_inr($invoice->grand_total) }}</span>
                    </div>
                    <div class="gr-progress" style="margin-top:8px;height:5px"><span style="width:{{ $invoice->paymentProgressPct() }}%"></span></div>
                </a>
            @empty
                <div class="gr-card gr-muted">No invoices.</div>
            @endforelse
        </div>
        @if ($invoices instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <x-data-table-pagination :paginator="$invoices" />
        @endif
    @endif

    @if ($tab === 'visits')
        <div class="portal-list">
            @forelse ($visits as $visit)
                <div class="gr-card">
                    <div class="gr-between">
                        <span class="gr-pill">{{ $visit->visit_type?->value }}</span>
                        <span class="gr-quiet" style="font-size:11px">{{ $visit->visit_date?->format('d M Y H:i') }}</span>
                    </div>
                    <div style="margin-top:8px;font-size:13px">{{ \Illuminate\Support\Str::limit($visit->customer_response, 140) }}</div>
                    <div class="gr-muted" style="font-size:12px;margin-top:6px">{{ $visit->outcome?->value }} · {{ $visit->by?->name }}</div>
                </div>
            @empty
                <div class="gr-card gr-muted">No visits logged.</div>
            @endforelse
        </div>
        @if ($visits instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <x-data-table-pagination :paginator="$visits" />
        @endif
    @endif
</section>

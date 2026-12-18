<section class="gr-content cust-page">
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="leads-kpi-grid crm-cust-kpi-grid">
        @foreach ($stages as $stageOption)
            @php $active = $stage === $stageOption['key']; @endphp
            <button type="button" class="leads-kpi {{ $active ? 'is-active' : '' }} tone-{{ $stageOption['tone'] }}" wire:click="setStage('{{ $stageOption['key'] }}')">
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">{{ $stageOption['label'] }}</span>
                    <span class="leads-kpi-icon"><i data-lucide="{{ $stageOption['icon'] }}"></i></span>
                </div>
                <div class="leads-kpi-value">{{ number_format($counts[$stageOption['key']] ?? 0) }}</div>
                <div class="leads-kpi-foot">{{ $active ? 'Showing now' : $stageOption['foot'] }}</div>
            </button>
        @endforeach
    </div>

    <div class="leads-toolbar">
        <div class="leads-filter-row">
            @foreach ($stages as $stageOption)
                <button type="button" class="leads-filter-btn {{ $stage === $stageOption['key'] ? 'is-active' : '' }}" wire:click="setStage('{{ $stageOption['key'] }}')">
                    {{ $stageOption['label'] }}
                </button>
            @endforeach
        </div>
        <div class="leads-search-wrap">
            <i data-lucide="search"></i>
            <input type="search" class="leads-search" placeholder="Search name, city, phone…" wire:model.live.debounce.300ms="search">
        </div>
    </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>City</th>
                    <th>Contact</th>
                    <th>Orders</th>
                    <th>Stage</th>
                    <th>Owner</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr wire:key="{{ $row['key'] }}">
                        <td><span class="cust-name">{{ $row['name'] }}</span></td>
                        <td>{{ $row['city'] ?: '—' }}</td>
                        <td>{{ $row['contact'] ?: '—' }}<div class="gr-quiet">{{ $row['phone'] }}</div></td>
                        <td class="gr-mono">{{ $row['orders'] }}</td>
                        <td>
                            <span class="leads-stage-pill {{ $row['stage'] === 'waiting' ? 'stage-converting' : ($row['stage'] === 'onboarded' ? 'stage-converted' : 'stage-open') }}">
                                {{ $row['meta'] }}
                            </span>
                        </td>
                        <td>{{ $row['owner'] ?: '—' }}</td>
                        <td class="cust-actions-col">
                            <div class="cust-actions">
                                <button type="button" class="gr-btn sm" wire:click="openDetail('{{ $row['key'] }}')">Details</button>
                                @if ($row['stage'] === 'interested' && $row['lead_id'])
                                    @can('create', App\Models\Customer::class)
                                        <a class="gr-btn primary sm" href="{{ route('crm.onboarding', $row['lead_id']) }}">Onboard</a>
                                    @endcan
                                @elseif ($row['customer_id'] && $row['stage'] === 'onboarded')
                                    @can('create', App\Models\Customer::class)
                                        <button type="button" class="gr-btn primary sm" wire:click="convert({{ $row['customer_id'] }})">Request as customer</button>
                                    @endcan
                                @elseif ($row['stage'] === 'waiting')
                                    <button type="button" class="gr-btn sm" disabled>Waiting</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="leads-empty">
                                <div class="gr-kpi-label">No CRM customers here</div>
                                <p class="gr-muted" style="margin:6px 0 0;font-size:13px">Onboard a lead and they land here. Request as customer sends them to L1 for the main book.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($detail)
        <div class="gr-modal-backdrop" wire:click.self="closeDetail">
            <div class="gr-modal" style="max-width:640px" wire:click.stop>
                <div class="gr-modal-head">
                    <div>
                        <strong>{{ $detail['name'] }}</strong>
                        <p>{{ $detail['meta'] }}</p>
                    </div>
                    <button type="button" class="gr-icon-btn" wire:click="closeDetail" aria-label="Close"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:14px">
                    <div class="c360-chip-row">
                        <div class="c360-chip"><span>Contact</span><strong>{{ $detail['contact'] ?: '—' }}{{ $detail['phone'] ? ' · '.$detail['phone'] : '' }}</strong></div>
                        <div class="c360-chip"><span>City</span><strong>{{ $detail['city'] ?: '—' }}</strong></div>
                        <div class="c360-chip"><span>Owner</span><strong>{{ $detail['owner'] ?: '—' }}</strong></div>
                        <div class="c360-chip"><span>Orders placed</span><strong>{{ $detail['orders'] }}</strong></div>
                    </div>
                    <div>
                        <div class="gr-kpi-label">Orders</div>
                        @if ($detailOrders->isNotEmpty())
                            <div class="gr-table-wrap" style="margin-top:8px">
                                <table class="gr-table">
                                    <thead>
                                        <tr>
                                            <th>SO #</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($detailOrders as $order)
                                            <tr>
                                                <td class="gr-mono"><a href="{{ route('ops.orders.show', $order) }}">{{ $order->so_number }}</a></td>
                                                <td>{{ $order->order_date?->format('d M Y') ?: '—' }}</td>
                                                <td>{{ $order->status?->value ?? '—' }}</td>
                                                <td class="gr-mono">{{ format_inr($order->grand_total) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="gr-quiet" style="margin:8px 0 0">No orders placed yet.</p>
                        @endif
                    </div>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="closeDetail">Close</button>
                    @if ($detail['stage'] === 'interested' && $detail['lead_id'])
                        @can('create', App\Models\Customer::class)
                            <a class="gr-btn primary" href="{{ route('crm.onboarding', $detail['lead_id']) }}">Onboard</a>
                        @endcan
                    @elseif ($detail['customer_id'] && $detail['stage'] === 'onboarded')
                        @can('create', App\Models\Customer::class)
                            <button type="button" class="gr-btn primary" wire:click="convert({{ $detail['customer_id'] }})">Request as customer</button>
                        @endcan
                    @endif
                </div>
            </div>
        </div>
    @endif
</section>

<section class="gr-content cust-page">
    @if (session('status'))
        <div class="gr-flash">{{ session('status') }}</div>
    @endif

    <div class="leads-kpi-grid cust-kpi-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))">
        <a href="{{ route('inv.purchase-orders', ['status' => 'pending']) }}" class="leads-kpi {{ $status === 'pending' ? 'is-active' : '' }} tone-hold" wire:navigate>
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Pending</span>
                <span class="leads-kpi-icon"><i data-lucide="file-clock"></i></span>
            </div>
            <div class="leads-kpi-value">{{ number_format($counts['pending']) }}</div>
            <div class="leads-kpi-foot">{{ $status === 'pending' ? 'Showing now' : 'Raised' }}</div>
        </a>
        <a href="{{ route('inv.purchase-orders', ['status' => 'approved']) }}" class="leads-kpi {{ $status === 'approved' ? 'is-active' : '' }} tone-active" wire:navigate>
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Approved</span>
                <span class="leads-kpi-icon"><i data-lucide="badge-check"></i></span>
            </div>
            <div class="leads-kpi-value">{{ number_format($counts['approved']) }}</div>
            <div class="leads-kpi-foot">{{ $status === 'approved' ? 'Showing now' : 'Ready to inward' }}</div>
        </a>
        <a href="{{ route('inv.purchase-orders', ['status' => 'rejected']) }}" class="leads-kpi {{ $status === 'rejected' ? 'is-active' : '' }} tone-blacklist" wire:navigate>
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Rejected</span>
                <span class="leads-kpi-icon"><i data-lucide="shield-off"></i></span>
            </div>
            <div class="leads-kpi-value">{{ number_format($counts['rejected']) }}</div>
            <div class="leads-kpi-foot">{{ $status === 'rejected' ? 'Showing now' : 'Not raised' }}</div>
        </a>
    </div>

    <div class="iv-list-bar">
        <div class="leads-search-wrap">
            <i data-lucide="search"></i>
            <input type="search" class="leads-search" placeholder="Search PO or supplier…" wire:model.live.debounce.300ms="search">
        </div>
        <div class="leads-filter-row">
            <a href="{{ route('inv.purchase-orders', ['status' => 'pending']) }}" class="leads-filter-btn {{ $status === 'pending' ? 'is-active' : '' }}" wire:navigate>Pending</a>
            <a href="{{ route('inv.purchase-orders', ['status' => 'approved']) }}" class="leads-filter-btn {{ $status === 'approved' ? 'is-active' : '' }}" wire:navigate>Approved</a>
            <a href="{{ route('inv.purchase-orders', ['status' => 'rejected']) }}" class="leads-filter-btn {{ $status === 'rejected' ? 'is-active' : '' }}" wire:navigate>Rejected</a>
        </div>
        <div style="justify-self:end">
            @can('inventory.create')
                <a href="{{ route('inv.purchase-orders.create') }}" class="gr-btn primary" wire:navigate>Create PO</a>
            @endcan
        </div>
    </div>

    <div class="gr-table-wrap cust-table-wrap">
        <table class="gr-table cust-table">
            <thead>
                <tr>
                    <th>PO</th>
                    <th>Supplier</th>
                    <th>Date</th>
                    <th class="num">Materials</th>
                    <th class="num">Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    @php
                        $amount = $order->lines->sum(fn ($line) => (float) $line->qty * (float) $line->rate);
                    @endphp
                    <tr wire:key="po-{{ $order->id }}">
                        <td>
                            <a href="{{ route('inv.purchase-orders.show', $order) }}" class="so-code" wire:navigate>{{ $order->po_number }}</a>
                        </td>
                        <td class="cust-name">{{ $order->supplier?->name }}</td>
                        <td>{{ $order->po_date?->format('d M Y') }}</td>
                        <td class="num">{{ $order->lines->count() }}</td>
                        <td class="num">{{ format_inr($amount) }}</td>
                        <td>
                            @if ($order->status === 'pending_approval')
                                <span class="cust-status tone-hold">Pending</span>
                            @elseif ($order->status === 'approved')
                                <span class="cust-status tone-active">Approved</span>
                            @elseif ($order->status === 'rejected')
                                <span class="cust-status tone-blacklist">Rejected</span>
                            @else
                                <span class="cust-status">{{ str_replace('_', ' ', $order->status) }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="dq-empty">
                            <div class="dq-empty-card">
                                <div class="gr-empty-icon"><i data-lucide="file-plus"></i></div>
                                <div class="gr-empty-title">No purchase orders here</div>
                                <p class="gr-empty-body">Create a purchase order with the supplier, the material, and the packing.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

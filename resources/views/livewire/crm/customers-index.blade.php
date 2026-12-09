<section class="gr-content cust-page">
    <div class="cust-head">
        <div>
            <h1 class="gr-heading" style="margin:0">Customers</h1>
            <p class="gr-subheading" style="margin:6px 0 0">Approved trading accounts with ownership scoping.</p>
        </div>
        @can('create', App\Models\Customer::class)
            <a href="{{ route('crm.onboarding') }}" class="gr-btn primary cust-new-btn">
                <i data-lucide="plus"></i> New customer
            </a>
        @endcan
    </div>

    <div class="leads-kpi-grid cust-kpi-grid">
        @foreach ($statuses as $statusOption)
            @php
                $active = $activeStatus === $statusOption['key'];
                $statusUrl = $statusOption['key'] === 'all'
                    ? route('crm.customers')
                    : route('crm.customers', ['status' => $statusOption['key']]);
            @endphp
            <a
                href="{{ $statusUrl }}"
                class="leads-kpi {{ $active ? 'is-active' : '' }} tone-{{ $statusOption['tone'] }}"
                wire:navigate
            >
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">{{ $statusOption['label'] }}</span>
                    <span class="leads-kpi-icon"><i data-lucide="{{ $statusOption['icon'] }}"></i></span>
                </div>
                <div class="leads-kpi-value">{{ number_format($counts[$statusOption['key']] ?? 0) }}</div>
                <div class="leads-kpi-foot">
                    {{ $active ? 'Showing now' : $statusOption['foot'] }}
                </div>
            </a>
        @endforeach
    </div>

    <div class="leads-toolbar cust-toolbar">
        <div class="leads-filter-row">
            @foreach ($statuses as $statusOption)
                @php
                    $statusUrl = $statusOption['key'] === 'all'
                        ? route('crm.customers')
                        : route('crm.customers', ['status' => $statusOption['key']]);
                @endphp
                <a
                    href="{{ $statusUrl }}"
                    class="leads-filter-btn {{ $activeStatus === $statusOption['key'] ? 'is-active' : '' }}"
                    wire:navigate
                >{{ $statusOption['label'] }}</a>
            @endforeach
        </div>

        <div class="leads-search-wrap">
            <i data-lucide="search"></i>
            <input
                type="search"
                class="leads-search"
                placeholder="Search code, name, city, GSTIN…"
                wire:model.live.debounce.300ms="search"
            >
        </div>
    </div>

    <div class="gr-table-wrap cust-table-wrap">
        <table class="gr-table cust-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('customer_code')">Code</th>
                    <th class="gr-sortable" wire:click="sortBy('name')">Name</th>
                    <th class="gr-sortable" wire:click="sortBy('credit_limit')">Credit limit</th>
                    <th class="gr-sortable" wire:click="sortBy('credit_period_days')">Period</th>
                    <th>Outstanding</th>
                    <th>Bounces</th>
                    <th class="gr-sortable" wire:click="sortBy('status')">Status</th>
                    <th>Last order</th>
                    <th class="cust-actions-col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $customer)
                    @php
                        $statusTone = match ($customer->status) {
                            \App\Enums\CustomerStatus::ACTIVE => 'active',
                            \App\Enums\CustomerStatus::ON_HOLD => 'hold',
                            \App\Enums\CustomerStatus::BLACKLISTED => 'blacklist',
                            default => 'all',
                        };
                        $statusLabel = match ($customer->status) {
                            \App\Enums\CustomerStatus::ACTIVE => 'Active',
                            \App\Enums\CustomerStatus::ON_HOLD => 'On hold',
                            \App\Enums\CustomerStatus::BLACKLISTED => 'Blacklisted',
                            default => $customer->status?->value ?? '—',
                        };
                        $outstanding = (float) ($outstandings[$customer->id] ?? 0);
                    @endphp
                    <tr wire:key="cust-{{ $customer->id }}" class="cust-row">
                        <td class="gr-mono">
                            <span class="cust-code">{{ $customer->customer_code }}</span>
                        </td>
                        <td>
                            <span class="cust-name">{{ $customer->name }}</span>
                            @if ($customer->grade)
                                <span class="gr-pill" style="margin-left:6px">{{ $customer->grade->code }}</span>
                            @endif
                        </td>
                        <td class="cust-money">{{ format_inr($customer->credit_limit) }}</td>
                        <td class="gr-mono">{{ $customer->credit_period_days }}d</td>
                        <td class="cust-money {{ $outstanding > 0 ? 'is-due' : '' }}">
                            {{ $outstanding > 0 ? format_inr($outstanding) : '—' }}
                        </td>
                        <td>
                            @if ($customer->bounced_count > 0)
                                <span class="gr-pill danger">{{ $customer->bounced_count }} flagged</span>
                            @else
                                <span class="gr-quiet">0</span>
                            @endif
                        </td>
                        <td>
                            <span class="cust-status tone-{{ $statusTone }}">{{ $statusLabel }}</span>
                        </td>
                        <td class="gr-muted">
                            {{ $customer->last_order_at ? \Illuminate\Support\Carbon::parse($customer->last_order_at)->format('d M Y') : '—' }}
                        </td>
                        <td class="cust-actions-col">
                            <a
                                href="{{ route('crm.customers.show', $customer) }}"
                                class="gr-btn primary cust-details-btn"
                                wire:navigate
                            >Details</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="cust-empty">
                            No customers
                            @if ($activeStatus !== 'all')
                                for {{ strtolower(str_replace('_', ' ', $activeStatus)) }}
                            @endif
                            @if ($search !== '')
                                matching “{{ $search }}”
                            @endif.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-data-table-pagination :paginator="$customers" />
</section>

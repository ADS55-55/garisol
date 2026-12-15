<section class="gr-content cust-page">
    <div class="leads-kpi-grid cust-kpi-grid">
        @foreach ($statuses as $statusOption)
            @php
                $active = $activeStatus === $statusOption['key'];
                $statusUrl = $statusOption['key'] === 'ACTIVE'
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

    <div class="iv-list-bar">
        <div>
            @can('create', App\Models\Customer::class)
                <a href="{{ route('crm.onboarding') }}" class="gr-btn primary sm">
                    <i data-lucide="plus"></i> New customer
                </a>
            @endcan
        </div>
        <div></div>
        <div class="leads-search-wrap" style="justify-self:end">
            <i data-lucide="search"></i>
            <input
                type="search"
                class="leads-search"
                placeholder="Search code, name, city, GSTIN…"
                wire:model.live.debounce.300ms="search"
            >
        </div>
    </div>

    @if ($activeStatus === 'waiting')
        <div class="gr-table-wrap cust-table-wrap">
            <table class="gr-table cust-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>City</th>
                        <th>Contact</th>
                        <th>Credit</th>
                        <th>By</th>
                        <th>Waiting</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($waitingRows as $request)
                        @php $payload = $request->payload ?? []; @endphp
                        <tr>
                            <td><span class="cust-name">{{ $payload['name'] ?? 'New customer' }}</span></td>
                            <td>{{ $payload['city'] ?? '—' }}</td>
                            <td>{{ $payload['contact_name'] ?? '—' }}<div class="gr-quiet">{{ $payload['phone'] ?? '' }}</div></td>
                            <td class="cust-money">{{ format_inr($payload['credit_limit'] ?? 0) }}<div class="gr-quiet">{{ $payload['credit_period_days'] ?? 0 }} days</div></td>
                            <td>{{ $request->requestedBy?->name ?? '—' }}</td>
                            <td><span class="cust-status tone-hold">{{ $request->status === \App\Enums\ApprovalStatus::PENDING_L2 ? 'Level 2' : 'Level 1' }}</span></td>
                            <td class="cust-actions-col">
                                <a class="gr-btn primary cust-details-btn" href="{{ route('command.approvals.show', $request) }}">Review</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="cust-empty">No customers waiting for approval.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($waitingRows && $waitingRows->total() > 0)
            <div class="gr-pagination">
                <div>Showing {{ $waitingRows->firstItem() }}–{{ $waitingRows->lastItem() }} of {{ $waitingRows->total() }}</div>
                <div class="cust-pager">
                    <button type="button" class="gr-btn sm" wire:click="previousPage" @disabled($waitingRows->onFirstPage())>Previous</button>
                    <span>Page {{ $waitingRows->currentPage() }} of {{ $waitingRows->lastPage() }}</span>
                    <button type="button" class="gr-btn sm" wire:click="nextPage" @disabled(! $waitingRows->hasMorePages())>Next</button>
                </div>
            </div>
        @endif
    @else
    <div class="gr-table-wrap cust-table-wrap">
        <table class="gr-table cust-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('customer_code')">Code</th>
                    <th class="gr-sortable" wire:click="sortBy('name')">Name</th>
                    <th>Grade</th>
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
                        </td>
                        <td>
                            @include('partials.grade-badge', ['customer' => $customer])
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
                            <div class="cust-actions">
                                <a
                                    href="{{ route('crm.customers.show', $customer) }}"
                                    class="gr-btn sm"
                                    wire:navigate
                                >Details</a>
                                @can('grade', $customer)
                                    <livewire:crm.customer-grade-action :customer-id="$customer->id" :key="'grade-row-'.$customer->id" />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="cust-empty">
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

    @if ($customers->total() > 0)
        <div class="gr-pagination">
            <div>Showing {{ $customers->firstItem() }}–{{ $customers->lastItem() }} of {{ $customers->total() }}</div>
            <div class="cust-pager">
                <button type="button" class="gr-btn sm" wire:click="previousPage" @disabled($customers->onFirstPage())>Previous</button>
                <span>Page {{ $customers->currentPage() }} of {{ $customers->lastPage() }}</span>
                <button type="button" class="gr-btn sm" wire:click="nextPage" @disabled(! $customers->hasMorePages())>Next</button>
            </div>
        </div>
    @endif
    @endif
</section>

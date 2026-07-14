<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <h1 class="gr-heading">Customers</h1>
            <p class="gr-subheading">Approved trading accounts with ownership scoping.</p>
        </div>
        @can('create', App\Models\Customer::class)
            <a href="{{ route('crm.onboarding') }}" class="gr-btn primary">+ New Customer</a>
        @endcan
    </div>

    <x-data-table-toolbar :search="$search" :per-page="$perPage" />

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('customer_code')">Code</th>
                    <th class="gr-sortable" wire:click="sortBy('name')">Name</th>
                    <th class="gr-sortable" wire:click="sortBy('city')">City</th>
                    <th>GSTIN</th>
                    <th>Owner</th>
                    <th class="gr-sortable" wire:click="sortBy('credit_limit')">Credit limit</th>
                    <th class="gr-sortable" wire:click="sortBy('credit_period_days')">Period</th>
                    <th>Outstanding</th>
                    <th class="gr-sortable" wire:click="sortBy('status')">Status</th>
                    <th>Last order</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr wire:key="cust-{{ $customer->id }}">
                        <td class="gr-mono"><a href="{{ route('crm.customers.show', $customer) }}" style="color:var(--green-light)">{{ $customer->customer_code }}</a></td>
                        <td style="font-weight:600"><a href="{{ route('crm.customers.show', $customer) }}" style="color:var(--text);text-decoration:none">{{ $customer->name }}</a></td>
                        <td>{{ $customer->city }}</td>
                        <td class="gr-mono">{{ $customer->gstin ?: '—' }}</td>
                        <td><span class="gr-pill info">{{ $customer->owner?->name }}</span></td>
                        <td>{{ format_inr($customer->credit_limit) }}</td>
                        <td class="gr-mono">{{ $customer->credit_period_days }}d</td>
                        <td class="gr-quiet">—</td>
                        <td><span class="gr-pill">{{ $customer->status?->value }}</span></td>
                        <td class="gr-muted">{{ $customer->last_order_at ? \Illuminate\Support\Carbon::parse($customer->last_order_at)->format('d M Y') : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="gr-muted">No customers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$customers" />
</section>

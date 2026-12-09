<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Customer Intelligence</h1>
            @can('reports.view')<p><a href="{{ route('reports.show', ['key' => 'm4', 'period' => $period]) }}">Open report</a></p>@endcan
            <p>{{ $glance['total'] }} customers. Billing split is {{ $label }}. Dormant means no invoice in {{ $glance['dormant_days'] }} days.</p>
        </div>
        <x-cmd-period :period="$period" />
    </div>
    <x-cmd-links :reads="['CRM customers', 'CTRL grading', 'ACCTS ledger', 'OPS invoices']" :acts="[]" />

    <div class="cmd-grid">
        <div class="gr-card">
            <h3>By grade</h3>
            @php $gradeMax = max(1, collect($glance['grades'])->max('count')); @endphp
            @foreach ($glance['grades'] as $grade)
                <x-cmd-bar :label="'Grade '.$grade['code']" :value="$grade['count']" :max="$gradeMax" :text="(string) $grade['count']" :href="gated_route('customers.view', 'crm.customers')" />
            @endforeach
        </div>
        <div class="gr-card">
            <h3>By status</h3>
            @php $statusMax = max(1, max($glance['statuses'])); @endphp
            @foreach ($glance['statuses'] as $label => $count)
                <x-cmd-bar :label="$label" :value="$count" :max="$statusMax" :text="(string) $count" :href="gated_route('customers.view', 'crm.customers')" />
            @endforeach
        </div>
        <div class="gr-card">
            <h3>New vs repeat billing</h3>
            @php $billMax = max(1, $glance['new_billed'], $glance['repeat_billed']); @endphp
            <x-cmd-bar label="New customers" :value="$glance['new_billed']" :max="$billMax" :href="gated_route('customers.view', 'crm.customers')" />
            <x-cmd-bar label="Repeat customers" :value="$glance['repeat_billed']" :max="$billMax" :href="gated_route('invoices.view', 'ops.invoices')" />
        </div>
    </div>

    <div class="cmd-grid" style="margin-top:14px;grid-template-columns:1fr 1fr">
        <div class="gr-card">
            <h3>Top customers by billing</h3>
            @php $topMax = max(1, collect($glance['top'])->max('billed')); @endphp
            @forelse ($glance['top'] as $row)
                <x-cmd-bar :label="$row['name']" :value="$row['billed']" :max="$topMax" :href="gated_route('customers.view', 'crm.customers.show', ['customer' => $row['customer_id']])" />
            @empty
                <p class="gr-quiet">No invoices in this period.</p>
            @endforelse
        </div>
        <div class="gr-card">
            <h3>Dormant</h3>
            <table class="gr-table">
                <thead><tr><th>Customer</th><th>Last invoice</th><th>Owner</th></tr></thead>
                <tbody>
                    @forelse ($glance['dormant'] as $row)
                        <tr>
                            <td>
                                @if (auth()->user()?->can('customers.view'))
                                    <a href="{{ route('crm.customers.show', $row['id']) }}"><b>{{ $row['name'] }}</b></a>
                                @else
                                    <b>{{ $row['name'] }}</b>
                                @endif
                            </td>
                            <td>{{ $row['last_invoice'] ? \Illuminate\Support\Carbon::parse($row['last_invoice'])->format('d M Y') : 'Never' }}</td>
                            <td>{{ $row['owner'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="gr-muted">No dormant customers.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

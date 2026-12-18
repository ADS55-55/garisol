<section class="portal-pad">
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="portal-book-pills" role="tablist" aria-label="My book">
        <button type="button" class="portal-book-pill {{ $book === 'leads' ? 'is-active' : '' }}" wire:click="setBook('leads')">
            <span>Leads</span>
            <b>{{ number_format($counts['leads']) }}</b>
        </button>
        <button type="button" class="portal-book-pill {{ $book === 'crm' ? 'is-active' : '' }}" wire:click="setBook('crm')">
            <span>My CRM customers</span>
            <b>{{ number_format($counts['crm']) }}</b>
        </button>
        <button type="button" class="portal-book-pill {{ $book === 'customers' ? 'is-active' : '' }}" wire:click="setBook('customers')">
            <span>Customers</span>
            <b>{{ number_format($counts['customers']) }}</b>
        </button>
    </div>

    <p class="portal-book-copy">
        @if ($book === 'leads')
            People you brought in. They are not customers yet.
        @elseif ($book === 'crm')
            Basic details are in. They can order on 100% advance. Request as customer sends them to L1 for the main book.
        @else
            Converted accounts in the main customer book.
        @endif
    </p>

    <input type="search" class="gr-input" style="margin-bottom:12px" placeholder="Search…" wire:model.live.debounce.300ms="search">

    @if ($book === 'leads')
        <div class="portal-list">
            @forelse ($leads as $lead)
                <article class="portal-card-link" style="cursor:default">
                    <div class="gr-between">
                        <div>
                            <div style="font-weight:700">{{ $lead->company_name }}</div>
                            <div class="gr-muted" style="font-size:12px">{{ $lead->contact_name }}{{ $lead->city ? ' · '.$lead->city : '' }}</div>
                        </div>
                        <span class="gr-pill">{{ $lead->promoted_at ? 'Interested' : $lead->status->value }}</span>
                    </div>
                    <div class="portal-book-row">
                        <span class="gr-quiet" style="font-size:11px">{{ $lead->visits_count }} {{ $lead->visits_count === 1 ? 'visit' : 'visits' }}</span>
                        <div class="cust-actions">
                            @if ($lead->promoted_at)
                                @can('create', App\Models\Customer::class)
                                    <a class="gr-btn primary sm" href="{{ route('portal.onboarding', $lead) }}">Onboard</a>
                                @endcan
                            @else
                                @can('create', App\Models\Visit::class)
                                    <a class="gr-btn sm" href="{{ route('portal.meet.visit', $lead) }}">Continue</a>
                                @endcan
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="gr-card gr-muted">No leads in your book yet.</div>
            @endforelse
        </div>
        <x-data-table-pagination :paginator="$leads" />
    @else
        <div class="portal-list">
            @forelse ($customers as $customer)
                @php $m = $meta[$customer->id] ?? ['outstanding' => 0, 'overdue' => false, 'waiting' => false]; @endphp
                <div class="portal-card-link" style="cursor:default">
                    <a href="{{ route('portal.customers.show', $customer) }}" class="gr-between" style="text-decoration:none;color:inherit">
                        <div>
                            <div class="gr-mono gr-quiet" style="font-size:11px">{{ $customer->customer_code }}</div>
                            <div style="font-weight:700">{{ $customer->name }}</div>
                            <div class="gr-muted" style="font-size:12px">{{ $customer->city }} @include('partials.grade-badge', ['customer' => $customer])</div>
                        </div>
                        <div style="text-align:right">
                            @if ($book === 'crm')
                                <div class="gr-quiet" style="font-size:12px">{{ $customer->sales_orders_count }} {{ $customer->sales_orders_count === 1 ? 'order' : 'orders' }}</div>
                                @if ($m['waiting'])
                                    <span class="gr-pill warn">Waiting</span>
                                @else
                                    <span class="gr-pill">100% advance</span>
                                @endif
                            @else
                                <div class="gr-mono" style="font-size:13px">{{ format_inr($m['outstanding']) }}</div>
                                @if ($m['overdue'])
                                    <span class="gr-pill danger">Overdue</span>
                                @endif
                            @endif
                        </div>
                    </a>
                    <div class="portal-book-row">
                        <span class="gr-row gr-quiet" style="font-size:11px">
                            <span>Visit {{ $customer->last_visit_at ? \Illuminate\Support\Carbon::parse($customer->last_visit_at)->format('d M') : '—' }}</span>
                            <span>·</span>
                            <span>Order {{ $customer->last_order_at ? \Illuminate\Support\Carbon::parse($customer->last_order_at)->format('d M') : '—' }}</span>
                        </span>
                        <div class="cust-actions">
                            @can('create', App\Models\SalesOrder::class)
                                @if ($customer->canPlaceOrder())
                                    <a class="gr-btn sm" href="{{ route('portal.orders.create', ['customer' => $customer->id]) }}">New order</a>
                                @endif
                            @endcan
                            @if ($book === 'crm' && ! $m['waiting'])
                                @can('create', App\Models\Customer::class)
                                    <button type="button" class="gr-btn primary sm" wire:click="convert({{ $customer->id }})">Request as customer</button>
                                @endcan
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="gr-card gr-muted">
                    @if ($book === 'crm')
                        No CRM customers yet. Onboard an interested lead first.
                    @else
                        No converted customers in your book yet.
                    @endif
                </div>
            @endforelse
        </div>
        @if ($customers)
            <x-data-table-pagination :paginator="$customers" />
        @endif
    @endif
</section>

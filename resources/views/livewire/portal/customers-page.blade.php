<section class="portal-pad">
    <div class="gr-between" style="margin-bottom:12px;align-items:flex-start">
        <div>
            <h1 class="gr-heading" style="font-size:22px;margin:0">My customers</h1>
            <p class="gr-muted" style="margin:6px 0 0;font-size:12px">Only accounts assigned to you.</p>
        </div>
    </div>
    <input type="search" class="gr-input" style="margin-bottom:12px" placeholder="Search your customers…" wire:model.live.debounce.300ms="search">

    <div class="portal-list">
        @forelse ($customers as $customer)
            @php $m = $meta[$customer->id] ?? ['outstanding' => 0, 'overdue' => false]; @endphp
            <a href="{{ route('portal.customers.show', $customer) }}" class="portal-card-link">
                <div class="gr-between">
                    <div>
                        <div class="gr-mono gr-quiet" style="font-size:11px">{{ $customer->customer_code }}</div>
                        <div style="font-weight:700">{{ $customer->name }}</div>
                        <div class="gr-muted" style="font-size:12px">{{ $customer->city }} @include('partials.grade-badge', ['customer' => $customer])</div>
                    </div>
                    <div style="text-align:right">
                        <div class="gr-mono" style="font-size:13px">{{ format_inr($m['outstanding']) }}</div>
                        @if ($m['overdue'])
                            <span class="gr-pill danger">Overdue</span>
                        @endif
                    </div>
                </div>
                <div class="gr-row gr-quiet" style="margin-top:10px;font-size:11px">
                    <span>Visit {{ $customer->last_visit_at ? \Illuminate\Support\Carbon::parse($customer->last_visit_at)->format('d M') : '—' }}</span>
                    <span>·</span>
                    <span>Order {{ $customer->last_order_at ? \Illuminate\Support\Carbon::parse($customer->last_order_at)->format('d M') : '—' }}</span>
                </div>
            </a>
        @empty
            <div class="gr-card gr-muted">No customers in your book.</div>
        @endforelse
    </div>
    <x-data-table-pagination :paginator="$customers" />
</section>

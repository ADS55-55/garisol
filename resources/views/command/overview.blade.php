@extends('layouts.garrisol')

@section('title', 'Overview')
@section('breadcrumb', 'Overview')

@section('content')
    <section class="gr-content">
        <h1 class="gr-heading">Good {{ now()->format('A') === 'AM' ? 'morning' : 'afternoon' }}, {{ explode(' ', auth()->user()->name)[0] }}.</h1>
        <p class="gr-subheading">Command overview — live module rollups.</p>

        <div class="gr-grid-2-1" style="margin-bottom:16px">
            <div class="gr-card">
                <div class="gr-between" style="margin-bottom:12px">
                    <div class="gr-kpi-label">Today's invoices</div>
                    <a href="{{ route('ops.invoices') }}" class="gr-btn" style="height:28px">View all</a>
                </div>
                <div class="gr-grid-3">
                    <div>
                        <div class="gr-quiet" style="font-size:11px">Count</div>
                        <div class="gr-kpi-value" style="font-size:28px">{{ $todaysInvoices['count'] }}</div>
                    </div>
                    <div>
                        <div class="gr-quiet" style="font-size:11px">Billed</div>
                        <div class="gr-kpi-value" style="font-size:28px">{{ format_inr($todaysInvoices['grand_total']) }}</div>
                        <div class="gr-muted" style="font-size:11px;margin-top:4px">Taxable {{ format_inr($todaysInvoices['taxable']) }} · GST {{ format_inr($todaysInvoices['gst']) }}</div>
                    </div>
                    <div>
                        <div class="gr-quiet" style="font-size:11px">Collected / Open</div>
                        <div class="gr-kpi-value" style="font-size:22px">{{ format_inr($todaysInvoices['paid']) }}</div>
                        <div class="gr-muted" style="font-size:11px;margin-top:4px">Unpaid {{ format_inr($todaysInvoices['unpaid']) }}</div>
                    </div>
                </div>
            </div>

            <div class="gr-card">
                <div class="gr-between" style="margin-bottom:12px">
                    <div class="gr-kpi-label">Action inbox · Overdue</div>
                    <a href="{{ route('ops.accounts.receivables') }}" class="gr-btn" style="height:28px">Receivables</a>
                </div>
                @forelse ($overdueInbox as $item)
                    <div class="gr-between" style="font-size:12px;margin-bottom:8px;gap:8px">
                        <div>
                            <a href="{{ route('ops.invoices.show', $item['invoice_id']) }}" class="gr-mono" style="color:var(--green-light)">{{ $item['invoice_number'] }}</a>
                            <div class="gr-muted">{{ $item['customer'] }} · {{ $item['days_overdue'] }}d overdue</div>
                        </div>
                        <span class="gr-mono gr-negative">{{ format_inr($item['balance']) }}</span>
                    </div>
                @empty
                    <p class="gr-muted" style="font-size:12px">No overdue invoices.</p>
                @endforelse
            </div>
        </div>

        <div class="gr-grid-3">
            <div class="gr-card"><div class="gr-kpi-label">Workspace</div><div class="gr-kpi-value" style="font-size:22px">Command</div></div>
            <div class="gr-card"><div class="gr-kpi-label">Role</div><div class="gr-kpi-value" style="font-size:22px">{{ auth()->user()->user_type?->value }}</div></div>
            <div class="gr-card"><div class="gr-kpi-label">Timezone</div><div class="gr-kpi-value" style="font-size:22px">Asia/Kolkata</div></div>
        </div>
    </section>
@endsection

<section class="gr-content sod-page">
    <div class="sod-head">
        <div>
            <div class="sod-meta">
                <span class="gr-mono">{{ $order->so_number }}</span>
                <span class="cust-status tone-{{ $order->status === \App\Enums\SalesOrderStatus::PENDING_APPROVAL ? 'hold' : ($order->status === \App\Enums\SalesOrderStatus::CANCELLED ? 'blacklist' : 'active') }}">
                    {{ str_replace('_', ' ', $order->status?->value ?? '') }}
                </span>
            </div>
            <h1 class="sod-title">{{ $order->customer?->name }}</h1>
            <p class="sod-sub">
                {{ $order->customer?->customer_code }}
                · {{ $order->order_date?->format('d M Y') }}
                · Owner {{ $order->owner?->name }}
            </p>
            @if ($order->auto_approval_note)
                <p class="grade-allow">{{ $order->auto_approval_note }}</p>
            @endif
        </div>
        <div class="sod-actions">
            <a href="{{ route('ops.orders') }}" class="gr-btn">
                <i data-lucide="arrow-left"></i> All orders
            </a>
            @if ($canCancel)
                <button type="button" class="gr-btn danger" wire:click="cancel" wire:confirm="Cancel this order and close open approvals?">Cancel order</button>
            @endif
        </div>
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif
    @error('status') <div class="gr-flash" style="border-color:rgba(220,90,90,.45)">{{ $message }}</div> @enderror

    @if ($needsDecision)
        @php
            $firstApproval = $openApprovals->first(fn ($request) => $request->status === \App\Enums\ApprovalStatus::PENDING_L1);
            $withAdmin = ! $firstApproval && $openApprovals->contains(fn ($request) => $request->status === \App\Enums\ApprovalStatus::PENDING_L2);
        @endphp
        <div class="sod-decision">
            <div>
                <div class="po-card-label" style="margin:0 0 4px">Sales approval</div>
                <p class="sod-decision-copy">{{ $withAdmin ? 'First approval is done. Waiting on the admin.' : 'This is the first approval. After this it goes to the admin.' }}</p>
            </div>
            <div class="sod-decision-btns">
                @if ($firstApproval && auth()->user()?->can('approve', $firstApproval))
                    <button type="button" class="gr-btn primary" wire:click="approveFirst">Approve</button>
                @elseif ($withAdmin)
                    <span class="gr-quiet">With admin</span>
                @endif
            </div>
        </div>
    @endif

    <div class="sod-progress">
        <div class="po-card-label">Progress</div>
        <x-order-stepper :order="$order" />
        @if ($order->isBlocked())
            <p class="gr-risk-strip" style="margin:12px 0 0">Hard blocked — waiting on linked approval.</p>
        @endif
    </div>

    <section class="po-credit po-credit--{{ $creditTone }} sod-credit">
        <div class="po-credit-top">
            <span class="po-card-label" style="margin:0">Customer credit</span>
            <span class="po-credit-pct">{{ $usagePct }}% of limit used</span>
        </div>
        <div class="gr-progress po-credit-bar"><span style="width:{{ min(100, $usagePct) }}%"></span></div>
        <div class="po-credit-metrics">
            <div><span>Exposure (invoices + open orders)</span><strong>{{ format_inr($creditInfo['outstanding']) }}</strong></div>
            <div><span>This order</span><strong>{{ format_inr($orderTotal) }}</strong></div>
            <div><span>Limit</span><strong>{{ format_inr($creditInfo['credit_limit']) }}</strong></div>
            <div><span>Available</span><strong class="{{ ($creditInfo['available_credit'] ?? 0) < 0 ? 'is-bad' : '' }}">{{ format_inr($creditInfo['available_credit']) }}</strong></div>
            <div><span>Term</span><strong>{{ $order->customer?->paymentTerm?->label ?? '—' }}</strong></div>
            <div><span>Period</span><strong>{{ $order->customer?->credit_period_days ?? '—' }}d</strong></div>
        </div>
        @if (($creditInfo['overdue_days'] ?? 0) > 0)
            <div class="po-credit-flag warn">Overdue {{ $creditInfo['overdue_days'] }} days</div>
        @endif
        @if ($creditTone === 'danger')
            <div class="po-credit-flag danger">Over / at credit limit — review carefully before approving</div>
        @endif
    </section>

    <div class="sod-layout">
        <div class="sod-main">
            <div class="gr-table-wrap sod-lines">
                <table class="gr-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Rate</th>
                            <th>Effective</th>
                            <th>GST%</th>
                            <th>Taxable</th>
                            <th>GST</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->lines as $line)
                            @php $below = (float) $line->rate < (float) $line->effective_base_rate - 0.0001; @endphp
                            <tr>
                                <td>
                                    <div style="font-weight:700">{{ $line->product?->name }}</div>
                                    <div class="gr-mono gr-quiet" style="font-size:11px">{{ $line->product?->item_code }}</div>
                                </td>
                                <td class="gr-mono">{{ rtrim(rtrim(number_format((float) $line->qty, 3, '.', ''), '0'), '.') }} {{ $line->uom }}</td>
                                <td class="gr-mono {{ $below ? 'gr-warning' : '' }}">{{ format_inr($line->rate) }}</td>
                                <td class="gr-mono gr-quiet">{{ format_inr($line->effective_base_rate) }}</td>
                                <td class="gr-mono">{{ $line->gst_rate_pct }}%</td>
                                <td class="gr-mono">{{ format_inr($line->line_taxable) }}</td>
                                <td class="gr-mono">{{ format_inr($line->line_gst) }}</td>
                                <td class="gr-mono" style="font-weight:700">{{ format_inr($line->line_total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="sod-side-card">
                <div class="po-card-label">Approval trail</div>
                @forelse ($approvals as $req)
                    <div class="sod-apr" wire:key="apr-{{ $req->id }}">
                        <div class="gr-between" style="margin-bottom:6px;gap:8px">
                            <span class="appr-pill">{{ $req->type->label() }}</span>
                            <span class="gr-mono gr-quiet" style="font-size:11px">{{ $req->created_at?->format('d M H:i') }}</span>
                        </div>
                        <div style="font-size:12px;margin-bottom:6px">
                            <span class="cust-status tone-{{ str_contains($req->status->value, 'PENDING') ? 'hold' : (in_array($req->status->value, ['REJECTED','SENT_BACK'], true) ? 'blacklist' : 'active') }}">{{ str_replace('_', ' ', $req->status->value) }}</span>
                            <span class="gr-quiet"> · {{ $req->requestedBy?->name }}</span>
                        </div>
                        @if ($req->context_snapshot['risk_summary'] ?? null)
                            <div class="gr-muted" style="font-size:12px;margin-bottom:8px">{{ $req->context_snapshot['risk_summary'] }}</div>
                        @endif
                        <a href="{{ route('command.approvals.show', $req) }}" class="gr-btn primary" style="height:30px;font-size:11px">Open approval</a>
                    </div>
                @empty
                    <p class="gr-muted" style="font-size:13px;margin:0">No approval requests — clean order.</p>
                @endforelse
            </div>
        </div>

        <aside class="sod-aside">
            <div class="sod-side-card">
                <div class="po-card-label">Totals</div>
                <div class="sod-total-row"><span>Taxable</span><strong>{{ format_inr($order->total_taxable) }}</strong></div>
                @if (($tax['tax_mode'] ?? '') === 'none')
                    <div class="sod-total-row"><span>Tax</span><strong>No tax</strong></div>
                @elseif ($tax['intra_state'])
                    <div class="sod-total-row"><span>CGST</span><strong>{{ format_inr($tax['cgst']) }}</strong></div>
                    <div class="sod-total-row"><span>SGST</span><strong>{{ format_inr($tax['sgst']) }}</strong></div>
                @else
                    <div class="sod-total-row"><span>IGST</span><strong>{{ format_inr($tax['igst']) }}</strong></div>
                @endif
                <div class="sod-total-row is-grand"><span>Grand</span><strong>{{ format_inr($order->grand_total) }}</strong></div>
                @if ($order->remarks)
                    <p class="gr-muted" style="font-size:12px;margin:10px 0 0">{{ $order->remarks }}</p>
                @endif
            </div>

            <div class="sod-side-card">
                <div class="gr-between" style="margin-bottom:10px">
                    <div class="po-card-label" style="margin:0">Dispatches</div>
                    @can('create', App\Models\Dispatch::class)
                        @if (in_array($order->status, [\App\Enums\SalesOrderStatus::APPROVED, \App\Enums\SalesOrderStatus::PARTIALLY_DISPATCHED, \App\Enums\SalesOrderStatus::INVOICED], true))
                            <a href="{{ route('ops.dispatch.create', $order) }}" class="gr-btn primary" style="height:28px;font-size:11px">Dispatch</a>
                        @endif
                    @endcan
                </div>
                @forelse ($order->dispatches as $d)
                    <div class="gr-between" style="font-size:13px;margin-bottom:6px">
                        @if (auth()->user()?->can('dispatch.view'))
                            <a href="{{ route('ops.dispatch.challan', $d) }}" class="gr-mono" style="color:var(--green-light)">{{ $d->dispatch_number }}</a>
                        @else
                            <span class="gr-mono">{{ $d->dispatch_number }}</span>
                        @endif
                        <span class="gr-quiet">{{ $d->dispatch_date?->format('d M Y') }}</span>
                    </div>
                @empty
                    <p class="gr-muted" style="font-size:12px;margin:0">None yet — after approval.</p>
                @endforelse
            </div>

            <div class="sod-side-card">
                <div class="po-card-label">Invoiced against</div>
                @forelse ($order->invoices as $inv)
                    <div class="gr-between" style="font-size:13px;margin-bottom:6px">
                        @if (auth()->user()?->can('invoices.view'))
                            <a href="{{ route('ops.invoices.show', $inv) }}" class="gr-mono" style="color:var(--green-light)">{{ $inv->invoice_number }}</a>
                        @else
                            <span class="gr-mono">{{ $inv->invoice_number }}</span>
                        @endif
                        <span class="gr-quiet">{{ format_inr($inv->grand_total) }}</span>
                    </div>
                @empty
                    <p class="gr-muted" style="font-size:12px;margin:0">Raised from the invoicing queue before dispatch.</p>
                @endforelse
            </div>
        </aside>
    </div>
</section>

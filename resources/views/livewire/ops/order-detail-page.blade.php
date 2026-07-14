<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <div class="gr-row" style="gap:8px;margin-bottom:6px">
                <span class="gr-mono gr-quiet">{{ $order->so_number }}</span>
                <span class="gr-pill {{ $order->status === \App\Enums\SalesOrderStatus::PENDING_APPROVAL ? 'warn' : ($order->status === \App\Enums\SalesOrderStatus::CANCELLED ? 'danger' : '') }}">{{ $order->status?->value }}</span>
            </div>
            <h1 class="gr-heading">{{ $order->customer?->name }}</h1>
            <p class="gr-subheading">{{ $order->order_date?->format('d M Y') }} · Owner {{ $order->owner?->name }}</p>
        </div>
        <div class="gr-row" style="gap:8px;flex-wrap:wrap">
            <a href="{{ route('ops.orders') }}" class="gr-btn">All orders</a>
            @if ($canCancel)
                <button type="button" class="gr-btn danger" wire:click="cancel" wire:confirm="Cancel this order and close open approvals?">Cancel order</button>
            @endif
        </div>
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif
    @error('status') <div class="gr-flash" style="border-color:rgba(220,90,90,.45)">{{ $message }}</div> @enderror

    <div class="gr-card" style="margin-bottom:16px">
        <div class="gr-kpi-label" style="margin-bottom:12px">Progress</div>
        <x-order-stepper :order="$order" />
        @if ($order->isBlocked())
            <p class="gr-risk-strip" style="margin-top:14px;margin-bottom:0">HARD BLOCKED — waiting on linked approval request(s).</p>
        @endif
    </div>

    <div class="gr-grid-2-1" style="margin-bottom:16px">
        <div class="gr-table-wrap">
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
                                <div style="font-weight:600">{{ $line->product?->name }}</div>
                                <div class="gr-mono gr-quiet" style="font-size:11px">{{ $line->product?->item_code }}</div>
                            </td>
                            <td class="gr-mono">{{ rtrim(rtrim(number_format((float) $line->qty, 3, '.', ''), '0'), '.') }} {{ $line->uom }}</td>
                            <td class="gr-mono {{ $below ? 'gr-warning' : '' }}">{{ format_inr($line->rate) }}</td>
                            <td class="gr-mono gr-quiet">{{ format_inr($line->effective_base_rate) }}</td>
                            <td class="gr-mono">{{ $line->gst_rate_pct }}%</td>
                            <td class="gr-mono">{{ format_inr($line->line_taxable) }}</td>
                            <td class="gr-mono">{{ format_inr($line->line_gst) }}</td>
                            <td class="gr-mono">{{ format_inr($line->line_total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="gr-card" style="display:grid;gap:8px;align-content:start">
            <div class="gr-kpi-label">Totals</div>
            <div class="gr-between"><span class="gr-quiet">Taxable</span><span class="gr-mono">{{ format_inr($order->total_taxable) }}</span></div>
            @if ($tax['intra_state'])
                <div class="gr-between"><span class="gr-quiet">CGST</span><span class="gr-mono">{{ format_inr($tax['cgst']) }}</span></div>
                <div class="gr-between"><span class="gr-quiet">SGST</span><span class="gr-mono">{{ format_inr($tax['sgst']) }}</span></div>
            @else
                <div class="gr-between"><span class="gr-quiet">IGST</span><span class="gr-mono">{{ format_inr($tax['igst']) }}</span></div>
            @endif
            <div class="gr-between" style="padding-top:8px;border-top:1px solid var(--border)">
                <span style="font-weight:700">Grand</span>
                <span class="gr-mono" style="font-size:18px;font-weight:700">{{ format_inr($order->grand_total) }}</span>
            </div>
            @if ($order->remarks)
                <p class="gr-muted" style="font-size:12px;margin-top:8px">{{ $order->remarks }}</p>
            @endif
        </div>
    </div>

    <div class="gr-grid-2-1">
        <div class="gr-card">
            <div class="gr-kpi-label" style="margin-bottom:14px">Approval trail</div>
            @forelse ($approvals as $req)
                <div class="gr-timeline-item" wire:key="apr-{{ $req->id }}">
                    <div class="gr-between" style="margin-bottom:4px">
                        <span class="gr-pill {{ $req->status->value === 'APPROVED' ? '' : ($req->status->value === 'REJECTED' || $req->status->value === 'SENT_BACK' ? 'danger' : 'warn') }}">{{ $req->type->value }}</span>
                        <span class="gr-mono gr-quiet" style="font-size:11px">{{ $req->created_at?->format('d M H:i') }}</span>
                    </div>
                    <div style="font-size:12px;margin-bottom:4px">
                        <span class="gr-pill">{{ $req->status->value }}</span>
                        · by {{ $req->requestedBy?->name }}
                    </div>
                    @if ($req->context_snapshot['risk_summary'] ?? null)
                        <div class="gr-muted" style="font-size:12px">{{ $req->context_snapshot['risk_summary'] }}</div>
                    @endif
                    @if ($req->l1_at)
                        <div class="gr-muted" style="font-size:11px;margin-top:4px">L1 {{ $req->l1By?->name }} · {{ $req->l1_at->format('d M H:i') }}{{ $req->l1_note ? ' — '.$req->l1_note : '' }}</div>
                    @endif
                    @if ($req->l2_at)
                        <div class="gr-muted" style="font-size:11px">L2 {{ $req->l2By?->name }} · {{ $req->l2_at->format('d M H:i') }}{{ $req->l2_note ? ' — '.$req->l2_note : '' }}</div>
                    @endif
                    <a href="{{ route('command.approvals') }}?selected={{ $req->id }}" class="gr-btn" style="height:28px;margin-top:8px;font-size:11px">Open in Approvals</a>
                </div>
            @empty
                <p class="gr-muted" style="font-size:13px">No approval requests — clean order.</p>
            @endforelse
        </div>

        <div style="display:grid;gap:12px">
            <div class="gr-card">
                <div class="gr-between" style="margin-bottom:10px">
                    <div class="gr-kpi-label">Dispatches</div>
                    @can('create', App\Models\Dispatch::class)
                        @if (in_array($order->status, [\App\Enums\SalesOrderStatus::APPROVED, \App\Enums\SalesOrderStatus::PARTIALLY_DISPATCHED], true))
                            <a href="{{ route('ops.dispatch.create', $order) }}" class="gr-btn primary" style="height:28px">Dispatch</a>
                        @endif
                    @endcan
                </div>
                @forelse ($order->dispatches as $d)
                    <div class="gr-between" style="font-size:13px;margin-bottom:6px">
                        <a href="{{ route('ops.dispatch.challan', $d) }}" class="gr-mono" style="color:var(--green-light)">{{ $d->dispatch_number }}</a>
                        <span>{{ $d->dispatch_date?->format('d M Y') }} · {{ $d->status?->value ?? $d->status }}</span>
                    </div>
                @empty
                    <p class="gr-muted" style="font-size:12px">None yet.</p>
                @endforelse
            </div>
            <div class="gr-card">
                <div class="gr-kpi-label" style="margin-bottom:10px">Invoices</div>
                @forelse ($order->invoices as $inv)
                    <div class="gr-between" style="font-size:13px;margin-bottom:6px">
                        <a href="{{ route('ops.invoices.show', $inv) }}" class="gr-mono" style="color:var(--green-light)">{{ $inv->invoice_number }}</a>
                        <span>{{ format_inr($inv->grand_total) }} · {{ $inv->display_status->value }}</span>
                    </div>
                @empty
                    <p class="gr-muted" style="font-size:12px">None yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</section>

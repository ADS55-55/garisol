<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <h1 class="gr-heading">New Sales Order</h1>
            <p class="gr-subheading">Live credit &amp; price hints — server re-checks everything on submit.</p>
        </div>
        <a href="{{ route($workspace === 'PORTAL' ? 'portal.orders' : 'ops.orders') }}" class="gr-btn">All orders</a>
    </div>

    <div class="gr-card" style="margin-bottom:16px;display:grid;gap:14px">
        <div style="display:grid;grid-template-columns:2fr 1fr 1fr;gap:12px">
            <div>
                <label class="gr-label">Customer</label>
                <select class="gr-input" wire:model.live="customerId">
                    <option value="">Select customer…</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->customer_code }} — {{ $c->name }}</option>
                    @endforeach
                </select>
                @error('customer_id') <div class="gr-error">{{ $message }}</div> @enderror
            </div>
            <div>
                <label class="gr-label">Order date</label>
                <input type="date" class="gr-input" wire:model.live="orderDate">
                @error('order_date') <div class="gr-error">{{ $message }}</div> @enderror
            </div>
            <div>
                <label class="gr-label">Tax mode</label>
                <input class="gr-input" disabled value="{{ $customerId ? ($intraState ? 'CGST + SGST (intra)' : 'IGST (inter)') : '—' }}" style="opacity:.75">
            </div>
        </div>
        <div>
            <label class="gr-label">Remarks</label>
            <input class="gr-input" wire:model="remarks" placeholder="Optional">
        </div>

        @if ($customerId)
            <div class="gr-credit-bar {{ $creditTone }}">
                <div class="gr-between" style="margin-bottom:8px">
                    <span class="gr-kpi-label">Credit check</span>
                    <span class="gr-mono" style="font-size:12px">{{ $usagePct }}% of limit</span>
                </div>
                <div class="gr-progress" style="height:8px;margin-bottom:10px">
                    <span style="width:{{ min(100, $usagePct) }}%;background:{{ $creditTone === 'danger' ? 'var(--danger)' : ($creditTone === 'warn' ? 'var(--warning)' : 'var(--green)') }}"></span>
                </div>
                <div class="gr-row" style="flex-wrap:wrap;font-size:12px;gap:16px">
                    <span>Exposure (invoices + open orders) <strong>{{ format_inr($creditInfo['outstanding']) }}</strong></span>
                    <span>This order <strong>{{ format_inr($orderTotal) }}</strong></span>
                    <span>Projected <strong>{{ format_inr($projected) }}</strong></span>
                    <span>Limit <strong>{{ format_inr($creditInfo['credit_limit']) }}</strong></span>
                    <span>Available <strong class="{{ $creditInfo['available_credit'] < 0 ? 'gr-negative' : '' }}">{{ format_inr($creditInfo['available_credit']) }}</strong></span>
                    @if ($creditInfo['overdue_days'] > 0)
                        <span class="gr-pill warn">Overdue {{ $creditInfo['overdue_days'] }}d</span>
                    @endif
                    @if ($creditTone === 'danger')
                        <span class="gr-pill danger">CREDIT_BREACH on submit</span>
                    @elseif ($creditTone === 'warn')
                        <span class="gr-pill warn">Near limit (≥90%)</span>
                    @endif
                </div>
            </div>
        @endif
    </div>

    <div class="gr-between" style="margin-bottom:10px">
        <div class="gr-kpi-label">Lines</div>
        <button type="button" class="gr-btn" wire:click="addLine">Add line</button>
    </div>

    <div class="gr-table-wrap" style="margin-bottom:16px">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>UoM</th>
                    <th>Rate</th>
                    <th>Effective / Floor</th>
                    <th>GST</th>
                    <th>Line total</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lines as $i => $line)
                    @php $hint = $lineHints[$i] ?? []; @endphp
                    <tr wire:key="so-line-{{ $i }}" class="{{ ($hint['needs_approval'] ?? false) ? 'gr-row-warn' : '' }}">
                        <td style="min-width:200px">
                            <select class="gr-input sm {{ ($hint['needs_approval'] ?? false) ? 'gr-input-warn' : '' }}" wire:model.live="lines.{{ $i }}.product_id">
                                <option value="">…</option>
                                @foreach ($products as $p)
                                    <option value="{{ $p->id }}">{{ $p->item_code }} — {{ $p->name }}</option>
                                @endforeach
                            </select>
                            @error('lines.'.$i.'.product_id') <div class="gr-error">{{ $message }}</div> @enderror
                            @if ($hint['needs_approval'] ?? false)
                                <div class="gr-inline-banner">Below floor — will require approval</div>
                            @endif
                        </td>
                        <td>
                            <input class="gr-input sm" style="width:90px" type="number" step="0.001" min="0" wire:model.live="lines.{{ $i }}.qty">
                            @error('lines.'.$i.'.qty') <div class="gr-error">{{ $message }}</div> @enderror
                        </td>
                        <td class="gr-mono">{{ $line['uom'] ?: '—' }}</td>
                        <td>
                            <input class="gr-input sm {{ ($hint['needs_approval'] ?? false) ? 'gr-input-warn' : '' }}" style="width:110px" type="number" step="0.01" min="0" wire:model.live="lines.{{ $i }}.rate">
                            @error('lines.'.$i.'.rate') <div class="gr-error">{{ $message }}</div> @enderror
                        </td>
                        <td style="font-size:11px">
                            @if ($line['effective_price'] !== null)
                                <div>{{ format_inr($line['effective_price']) }} <span class="gr-quiet">({{ $line['source'] }})</span></div>
                                <div class="gr-muted">Floor {{ format_inr($line['floor_price']) }}</div>
                            @else
                                <span class="gr-quiet">—</span>
                            @endif
                        </td>
                        <td style="font-size:11px;white-space:nowrap">
                            @if (($line['gst_rate_pct'] ?? null) !== null)
                                <div>{{ $line['gst_rate_pct'] }}%</div>
                                @if ($intraState)
                                    <div class="gr-muted">C {{ format_inr($hint['cgst'] ?? 0) }} / S {{ format_inr($hint['sgst'] ?? 0) }}</div>
                                @else
                                    <div class="gr-muted">IGST {{ format_inr($hint['igst'] ?? 0) }}</div>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td class="gr-mono">{{ format_inr($hint['total'] ?? 0) }}</td>
                        <td>
                            <button type="button" class="gr-btn" style="height:28px;padding:0 8px" wire:click="removeLine({{ $i }})">×</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="gr-card gr-between" style="align-items:flex-end">
        <div style="font-size:13px">
            <div>Taxable <strong>{{ format_inr($runningTaxable) }}</strong></div>
            <div>GST <strong>{{ format_inr($runningGst) }}</strong></div>
            <div style="font-size:18px;margin-top:6px">Grand <strong>{{ format_inr($orderTotal) }}</strong></div>
        </div>
        <button type="button" class="gr-btn primary" wire:click="place" wire:loading.attr="disabled">Place order</button>
    </div>
</section>

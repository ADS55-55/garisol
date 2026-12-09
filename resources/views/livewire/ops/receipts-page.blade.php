<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Payment Receipts</h1>
            <p class="gr-subheading">Money in, allocated against invoices. The salesperson is told on every receipt.</p>
        </div>
        @if ($canCreate)
            <button type="button" class="gr-btn primary" wire:click="openModal"><i data-lucide="plus"></i> New receipt</button>
        @endif
    </div>
    <x-inv-links
        :uses="['OPS Invoices (open)', 'CRM Customer', 'CTRL Receipt series']"
        :feeds="['Invoice status', 'Customer ledger', 'Receivables', 'Salesperson notification', 'PDC register']"
    />
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif
    @error('status') <div class="gr-flash">{{ $message }}</div> @enderror
    @error('amount') <div class="gr-error">{{ $message }}</div> @enderror

    <div class="inv-kpis" style="grid-template-columns:repeat(4,minmax(0,1fr))">
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Collected · this month</div><div class="gr-kpi-value">{{ format_inr($kpis['collected']) }}</div><div class="gr-quiet">{{ $kpis['count'] }} receipts</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">On account</div><div class="gr-kpi-value">{{ format_inr($kpis['on_account']) }}</div><div class="gr-quiet">Not yet allocated</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">PDCs held</div><div class="gr-kpi-value">{{ format_inr($kpis['pdc']) }}</div><div class="gr-quiet">{{ $kpis['pdc_count'] }} cheques</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Top mode · this month</div><div class="gr-kpi-value">{{ $kpis['top_mode'] }}</div><div class="gr-quiet">By cleared value</div></div>
    </div>

    <div class="inv-toolbar">
        <div class="inv-seg">
            <button type="button" class="{{ $mode === '' ? 'on' : '' }}" wire:click="setMode('')">All</button>
            @foreach ($modes as $item)
                <button type="button" class="{{ $mode === $item->value ? 'on' : '' }}" wire:click="setMode('{{ $item->value }}')">{{ $item->value }}</button>
            @endforeach
        </div>
        <input class="gr-input" style="max-width:240px" placeholder="Receipt, customer, UTR, cheque…" wire:model.live.debounce.300ms="search">
    </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Receipt</th><th>Date</th><th>Customer</th><th>Mode</th><th>Reference</th>
                    <th class="num">Amount</th><th class="num">Allocated</th><th class="num">On account</th><th>Salesperson</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($receipts as $receipt)
                    @php
                        $allocated = (float) $receipt->allocations->sum('amount');
                        $left = max(0, (float) $receipt->amount - $allocated);
                    @endphp
                    <tr wire:key="rcpt-{{ $receipt->id }}">
                        <td class="gr-mono">{{ $receipt->receipt_number }}</td>
                        <td>{{ $receipt->receipt_date?->timezone('Asia/Kolkata')->format('d M Y') }}</td>
                        <td><b>{{ $receipt->customer?->name }}</b></td>
                        <td><span class="gr-pill {{ $receipt->mode?->value === 'PDC' ? 'info' : '' }}">{{ $receipt->mode?->value }}</span></td>
                        <td class="gr-muted">{{ $receipt->reference_no ?: ($receipt->bank_name ?: '—') }}</td>
                        <td class="num"><b>{{ format_inr($receipt->amount) }}</b></td>
                        <td class="num">{{ format_inr($allocated) }}</td>
                        <td class="num">{{ $left > 0 ? format_inr($left) : '—' }}</td>
                        <td>{{ $receipt->customer?->owner?->name ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="gr-muted">No receipts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($receipts instanceof \Illuminate\Pagination\LengthAwarePaginator)
        <x-data-table-pagination :paginator="$receipts" />
    @endif

    @if ($showModal || $errors->isNotEmpty())
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;max-height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <strong style="font-size:18px">New receipt</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body" style="min-height:0">
                <div class="inv-form">
                    <div class="s2">
                        <label class="gr-label">Customer</label>
                        <select class="gr-input" wire:model.live="customerId">
                            <option value="">Select…</option>
                            @foreach ($customerOptions as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="gr-label">Receipt date</label>
                        <input class="gr-input" type="date" wire:model="form.receipt_date">
                    </div>
                    <div>
                        <label class="gr-label">Amount received</label>
                        <input class="gr-input" type="number" step="0.01" wire:model.live="form.amount">
                    </div>
                </div>
                <div class="gr-kpi-label" style="margin:16px 0 8px">Payment mode</div>
                <div class="inv-seg">
                    @foreach ($modes as $item)
                        <button type="button" class="{{ ($form['mode'] ?? '') === $item->value ? 'on' : '' }}" wire:click="$set('form.mode', '{{ $item->value }}')">{{ $item->value }}</button>
                    @endforeach
                </div>
                <div class="inv-form" style="margin-top:12px">
                    @if (in_array($form['mode'] ?? '', ['UPI', 'NEFT', 'CHEQUE', 'PDC', 'LC']))
                        <div>
                            <label class="gr-label">{{ in_array($form['mode'], ['CHEQUE', 'PDC']) ? 'Cheque no' : 'UTR / reference' }}</label>
                            <input class="gr-input" wire:model="form.reference_no">
                        </div>
                        <div>
                            <label class="gr-label">Bank</label>
                            <input class="gr-input" wire:model="form.bank_name">
                        </div>
                    @endif
                    @if (in_array($form['mode'] ?? '', ['CHEQUE', 'PDC']))
                        <div>
                            <label class="gr-label">{{ ($form['mode'] ?? '') === 'PDC' ? 'Maturity date' : 'Cheque date' }}</label>
                            <input class="gr-input" type="date" wire:model="form.cheque_date">
                        </div>
                    @endif
                    <div class="s2">
                        <label class="gr-label">Remarks</label>
                        <input class="gr-input" wire:model="form.remarks">
                    </div>
                </div>

                <div class="gr-between" style="margin:16px 0 8px">
                    <div class="gr-kpi-label">Allocate against open invoices</div>
                    <button type="button" class="gr-btn" wire:click="autoAllocate">Auto: oldest first</button>
                </div>
                <div class="gr-table-wrap">
                    <table class="gr-table">
                        <thead><tr><th></th><th>Invoice</th><th>Due</th><th class="num">Balance</th><th>Allocate</th></tr></thead>
                        <tbody>
                            @forelse ($openInvoices as $invoice)
                                <tr wire:key="alloc-{{ $invoice->id }}">
                                    <td><input type="checkbox" wire:model.live="selectedInvoices.{{ $invoice->id }}"></td>
                                    <td class="gr-mono">{{ $invoice->invoice_number }}</td>
                                    <td>{{ $invoice->due_date?->format('d M Y') }}</td>
                                    <td class="num">{{ format_inr($invoice->balance) }}</td>
                                    <td><input class="gr-input" style="max-width:120px" wire:model="allocationAmounts.{{ $invoice->id }}"></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="gr-muted">{{ $customerId ? 'No open invoices. The amount stays on account.' : 'Choose a customer.' }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="inv-meta" style="margin-top:14px">
                    <div><small>Received</small><b>{{ format_inr((float) ($form['amount'] ?: 0)) }}</b></div>
                    <div><small>Allocated</small><b>{{ format_inr($allocTotal) }}</b></div>
                    <div><small>On account</small><b>{{ format_inr($onAccount) }}</b></div>
                    <div><small>Customer</small><b>{{ $selectedCustomer?->name ?: '—' }}</b></div>
                </div>
                <p class="gr-quiet" style="margin-top:10px">Saving updates the invoices, the ledger, and receivables, and tells {{ $selectedCustomer?->owner?->name ?: 'the salesperson' }}.</p>
            </div>
            <div class="inv-drawer-foot">
                <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                <button type="button" class="gr-btn primary" wire:click="save">Save receipt</button>
            </div>
        </aside>
    @endif
</section>

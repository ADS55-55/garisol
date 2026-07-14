<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <h1 class="gr-heading">Payment Receipts</h1>
            <p class="gr-subheading">Record collections, allocate oldest-first, manage PDC register.</p>
        </div>
        @if ($canCreate)
            <button type="button" class="gr-btn primary" wire:click="openModal">+ Record payment</button>
        @endif
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif
    @error('status') <div class="gr-flash" style="border-color:rgba(220,90,90,.45)">{{ $message }}</div> @enderror

    <div class="gr-tabs">
        <button type="button" class="gr-tab {{ $tab === 'receipts' ? 'active' : '' }}" wire:click="setTab('receipts')">Receipts</button>
        <button type="button" class="gr-tab {{ $tab === 'pdc' ? 'active' : '' }}" wire:click="setTab('pdc')">PDC Register</button>
    </div>

    <x-data-table-toolbar :search="$search" :per-page="$perPage" />

    @if ($tab === 'receipts')
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Mode</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($receipts as $r)
                        <tr>
                            <td class="gr-mono">{{ $r->receipt_number }}</td>
                            <td>{{ $r->receipt_date?->format('d M Y') }}</td>
                            <td>{{ $r->customer?->name }}</td>
                            <td><span class="gr-pill info">{{ $r->mode?->value }}</span></td>
                            <td class="gr-mono">{{ format_inr($r->amount) }}</td>
                            <td><span class="gr-pill {{ $r->status === \App\Enums\PaymentReceiptStatus::BOUNCED ? 'danger' : ($r->status === \App\Enums\PaymentReceiptStatus::PENDING_PDC ? 'warn' : '') }}">{{ $r->status?->value }}</span></td>
                            <td class="gr-muted">{{ $r->recordedBy?->name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="gr-muted">No receipts yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-data-table-pagination :paginator="$receipts" />
    @else
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>Customer</th>
                        <th>Cheque date</th>
                        <th>Amount</th>
                        <th>Reference</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pdcs as $r)
                        <tr>
                            <td class="gr-mono">{{ $r->receipt_number }}</td>
                            <td>{{ $r->customer?->name }}</td>
                            <td class="gr-mono {{ $r->cheque_date && $r->cheque_date->lte(now()) ? 'gr-warning' : '' }}">{{ $r->cheque_date?->format('d M Y') }}</td>
                            <td class="gr-mono">{{ format_inr($r->amount) }}</td>
                            <td class="gr-mono">{{ $r->reference_no ?: '—' }}</td>
                            <td>
                                @if ($canEdit)
                                    <div class="gr-row">
                                        <button type="button" class="gr-btn primary" style="height:28px" wire:click="clearPdc({{ $r->id }})" wire:confirm="Mark this PDC cleared? Allocations will take effect.">Mark cleared</button>
                                        <button type="button" class="gr-btn danger" style="height:28px" wire:click="bouncePdc({{ $r->id }})" wire:confirm="Bounce this cheque? Allocations reverse and owner is notified.">Bounce</button>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="gr-muted">No pending PDCs.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-data-table-pagination :paginator="$pdcs" />
    @endif

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal wide">
                <div class="gr-modal-head">
                    <strong>Record payment</strong>
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Close</button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:14px">
                    @error('amount') <div class="gr-error">{{ $message }}</div> @enderror
                    @error('customer_id') <div class="gr-error">{{ $message }}</div> @enderror

                    @if ($selectedCustomer)
                        <div class="gr-card" style="padding:12px">
                            Customer: <strong>{{ $selectedCustomer->name }}</strong>
                            <span class="gr-mono gr-quiet">{{ $selectedCustomer->customer_code }}</span>
                            <button type="button" class="gr-btn" style="height:28px;margin-left:8px" wire:click="$set('customerId', null)">Change</button>
                        </div>
                    @else
                        <div>
                            <label class="gr-label">Customer</label>
                            <input class="gr-input" wire:model.live.debounce.300ms="customerSearch" placeholder="Search name or code…">
                            <div class="gr-table-wrap" style="margin-top:8px;max-height:160px;overflow:auto">
                                <table class="gr-table">
                                    <tbody>
                                        @forelse ($customers as $c)
                                            <tr style="cursor:pointer" wire:click="selectCustomer({{ $c->id }})">
                                                <td style="font-weight:600">{{ $c->name }}</td>
                                                <td class="gr-mono">{{ $c->customer_code }}</td>
                                            </tr>
                                        @empty
                                            <tr><td class="gr-muted">Type to search…</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px">
                        <div>
                            <label class="gr-label">Amount</label>
                            <input type="number" step="0.01" class="gr-input" wire:model.live.debounce.400ms="form.amount">
                        </div>
                        <div>
                            <label class="gr-label">Mode</label>
                            <select class="gr-input" wire:model.live="form.mode">
                                @foreach ($modes as $mode)
                                    <option value="{{ $mode->value }}">{{ $mode->value }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="gr-label">Date</label>
                            <input type="date" class="gr-input" wire:model="form.receipt_date">
                        </div>
                        <div>
                            <label class="gr-label">Reference / UTR / Cheque no</label>
                            <input class="gr-input" wire:model="form.reference_no">
                        </div>
                        <div>
                            <label class="gr-label">Bank</label>
                            <input class="gr-input" wire:model="form.bank_name">
                        </div>
                        <div>
                            <label class="gr-label">Cheque date (PDC)</label>
                            <input type="date" class="gr-input" wire:model="form.cheque_date">
                            @error('cheque_date') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    @if ($selectedCustomer)
                        <div>
                            <div class="gr-between" style="margin-bottom:8px">
                                <div class="gr-kpi-label">Open invoices (oldest first)</div>
                                <button type="button" class="gr-btn" style="height:28px" wire:click="autoAllocate">Re-auto allocate</button>
                            </div>
                            <div class="gr-table-wrap">
                                <table class="gr-table">
                                    <thead>
                                        <tr>
                                            <th></th>
                                            <th>Invoice</th>
                                            <th>Date</th>
                                            <th>Total</th>
                                            <th>Balance</th>
                                            <th>Allocate</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($openInvoices as $inv)
                                            <tr>
                                                <td><input type="checkbox" class="gr-check" wire:model.live="selectedInvoices.{{ $inv->id }}"></td>
                                                <td class="gr-mono">{{ $inv->invoice_number }}</td>
                                                <td>{{ $inv->invoice_date?->format('d M Y') }}</td>
                                                <td class="gr-mono">{{ format_inr($inv->grand_total) }}</td>
                                                <td class="gr-mono">{{ format_inr($inv->balance) }}</td>
                                                <td>
                                                    <input type="number" step="0.01" class="gr-input sm" style="width:110px"
                                                           wire:model.blur="allocationAmounts.{{ $inv->id }}"
                                                           @disabled(!($selectedInvoices[$inv->id] ?? false))>
                                                    <div class="gr-progress" style="margin-top:6px;height:4px">
                                                        @php
                                                            $bal = max(0.01, (float) $inv->balance);
                                                            $pct = min(100, round(((float)($allocationAmounts[$inv->id] ?? 0) / $bal) * 100, 1));
                                                        @endphp
                                                        <span style="width:{{ $pct }}%"></span>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="gr-muted">No open invoices — full amount will be on account.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="gr-row" style="margin-top:10px;font-size:12px">
                                <span>Allocated <strong>{{ format_inr($allocTotal) }}</strong></span>
                                <span class="gr-quiet">On account <strong>{{ format_inr($onAccount) }}</strong></span>
                            </div>
                        </div>
                    @endif

                    <div>
                        <label class="gr-label">Remarks</label>
                        <input class="gr-input" wire:model="form.remarks">
                    </div>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save" wire:loading.attr="disabled">Save receipt</button>
                </div>
            </div>
        </div>
    @endif
</section>

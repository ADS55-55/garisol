<section class="portal-pad po-create">
    <div class="po-create-head">
        <div>
            <a
                href="{{ $customerId ? route('portal.customers.show', $customerId) : route('portal.orders') }}"
                class="portal-back"
                wire:navigate
            >
                <i data-lucide="arrow-left"></i>
                {{ $customerId ? 'Customer' : 'Orders' }}
            </a>
            <h1 class="po-create-title">New order</h1>
            <p class="po-create-sub">Credit &amp; price are checked live. Submit sends it to Sales Orders for confirmation when needed.</p>
        </div>
        <a href="{{ route('portal.orders') }}" class="po-all-orders" wire:navigate>
            <i data-lucide="scroll-text"></i>
            All orders
        </a>
    </div>

    @if (session('status'))
        <div class="gr-flash" style="margin-bottom:12px">{{ session('status') }}</div>
    @endif

    <section class="po-card">
        <div class="po-card-label">Order details</div>

        <div class="po-field">
            <label class="gr-label">Customer</label>
            @if ($customerId && ($customers->firstWhere('id', $customerId)))
                @php $selected = $customers->firstWhere('id', $customerId); @endphp
                <div class="po-customer-chip">
                    <strong>{{ $selected->name }}</strong>
                    <span class="gr-mono">{{ $selected->customer_code }}</span>
                </div>
                <input type="hidden" wire:model="customerId">
            @else
                <select class="gr-input" wire:model.live="customerId">
                    <option value="">Select customer…</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} · {{ $c->customer_code }}{{ $c->in_main_book ? '' : ' · CRM · 100% advance' }}</option>
                    @endforeach
                </select>
            @endif
            @error('customer_id') <div class="gr-error">{{ $message }}</div> @enderror
        </div>

        <div class="po-grid-2">
            <div class="po-field">
                <label class="gr-label">Order date</label>
                <input type="date" class="gr-input" wire:model.live="orderDate">
                @error('order_date') <div class="gr-error">{{ $message }}</div> @enderror
            </div>
            <div class="po-field">
                <span class="gr-label">Tax mode</span>
                <div class="po-tax-pill {{ $customerId ? '' : 'is-empty' }}">
                    @if (! $customerId)
                        Select customer
                    @elseif ($intraState)
                        CGST + SGST
                    @else
                        IGST
                    @endif
                </div>
            </div>
        </div>

        <div class="po-field" style="margin-bottom:0">
            <label class="gr-label">Remarks</label>
            <input class="gr-input" wire:model="remarks" placeholder="Optional note for the office">
        </div>
    </section>

    @if ($customerId)
        <section class="po-credit po-credit--{{ $creditTone }}">
            <div class="po-credit-top">
                <span class="po-card-label" style="margin:0">Credit check</span>
                <span class="po-credit-pct">{{ $usagePct }}% of limit</span>
            </div>
            <div class="gr-progress po-credit-bar">
                <span style="width:{{ min(100, $usagePct) }}%"></span>
            </div>
            <div class="po-credit-metrics">
                <div><span>Exposure (invoices + open orders)</span><strong>{{ format_inr($creditInfo['outstanding']) }}</strong></div>
                <div><span>This order</span><strong>{{ format_inr($orderTotal) }}</strong></div>
                <div><span>Projected</span><strong>{{ format_inr($projected) }}</strong></div>
                <div><span>Limit</span><strong>{{ format_inr($creditInfo['credit_limit']) }}</strong></div>
                <div><span>Available</span><strong class="{{ $creditInfo['available_credit'] < 0 ? 'is-bad' : '' }}">{{ format_inr($creditInfo['available_credit']) }}</strong></div>
            </div>
            @if ($creditInfo['overdue_days'] > 0)
                <div class="po-credit-flag warn">Overdue {{ $creditInfo['overdue_days'] }} days</div>
            @endif
            @if ($blocks !== [])
                <div class="po-credit-flag danger">This order is blocked</div>
                @foreach ($blocks as $block)
                    <div class="po-credit-flag danger">{{ $block }}</div>
                @endforeach
            @elseif ($creditTone === 'danger')
                <div class="po-credit-flag danger">Credit breach on submit — needs approval</div>
            @elseif ($creditTone === 'warn')
                <div class="po-credit-flag warn">Near credit limit (≥90%)</div>
            @endif
        </section>
    @endif

    <section class="po-card">
        <div class="po-lines-head">
            <div class="po-card-label" style="margin:0">Lines</div>
            <button type="button" class="gr-btn" wire:click="addLine">
                <i data-lucide="plus"></i> Add line
            </button>
        </div>

        <div class="po-lines">
            @foreach ($lines as $i => $line)
                @php $hint = $lineHints[$i] ?? []; @endphp
                <article class="po-line {{ ($hint['needs_approval'] ?? false) ? 'needs-approval' : '' }}" wire:key="po-line-{{ $i }}">
                    <div class="po-line-top">
                        <span class="po-line-num">Line {{ $i + 1 }}</span>
                        <button type="button" class="po-line-remove" wire:click="removeLine({{ $i }})" aria-label="Remove line">
                            <i data-lucide="x"></i>
                        </button>
                    </div>

                    <div class="po-field">
                        <label class="gr-label">Product</label>
                        <select class="gr-input {{ ($hint['needs_approval'] ?? false) ? 'gr-input-warn' : '' }}" wire:model.live="lines.{{ $i }}.product_id">
                            <option value="">Choose product…</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}">{{ $p->item_code }} — {{ $p->name }}</option>
                            @endforeach
                        </select>
                        @error('lines.'.$i.'.product_id') <div class="gr-error">{{ $message }}</div> @enderror
                        @if ($hint['blocked'] ?? false)
                            <div class="po-line-warn">Has to sit above the base selling price. This order cannot be placed.</div>
                        @endif
                    </div>

                    <div class="po-grid-3">
                        <div class="po-field">
                            <label class="gr-label">Qty</label>
                            <input class="gr-input" type="number" step="0.001" min="0" wire:model.live="lines.{{ $i }}.qty">
                            @error('lines.'.$i.'.qty') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div class="po-field">
                            <span class="gr-label">UoM</span>
                            <div class="po-readonly">{{ $line['uom'] ?: '—' }}</div>
                        </div>
                        <div class="po-field">
                            <label class="gr-label">Rate</label>
                            <input class="gr-input {{ ($hint['needs_approval'] ?? false) ? 'gr-input-warn' : '' }}" type="number" step="0.01" min="0" wire:model.live="lines.{{ $i }}.rate">
                            @error('lines.'.$i.'.rate') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="po-line-meta">
                        <span>
                            @if ($line['effective_price'] !== null)
                                Base {{ format_inr($line['effective_price'] ?? $line['floor_price']) }}
                                · quote above this
                            @else
                                Pricing —
                            @endif
                        </span>
                        <strong>{{ format_inr($hint['total'] ?? 0) }}</strong>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="po-summary">
        <div class="po-summary-rows">
            <div><span>Taxable</span><strong>{{ format_inr($runningTaxable) }}</strong></div>
            <div><span>GST</span><strong>{{ format_inr($runningGst) }}</strong></div>
            <div class="po-summary-grand"><span>Grand total</span><strong>{{ format_inr($orderTotal) }}</strong></div>
        </div>
        @error('customer_id') <div class="gr-error">{{ $message }}</div> @enderror
        <button type="button" class="gr-btn primary po-submit" wire:click="place" wire:loading.attr="disabled" @disabled($blocks !== [] || ($priceBlocked ?? false) || count($lines) === 0)>
            Place order
        </button>
    </section>
</section>

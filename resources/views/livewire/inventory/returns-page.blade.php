<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Returns & Replacement</h1>
            <p class="gr-subheading">Goods coming back against an invoice, inspection, and the replacement that goes out.</p>
        </div>
        @can('inventory.create')
            <button type="button" class="gr-btn primary" wire:click="openForm"><i data-lucide="plus"></i> New return</button>
        @endcan
    </div>
    <x-inv-links
        :uses="['OPS Invoices', 'Dispatch batches', 'CRM Customer']"
        :feeds="['GRN (return inward)', 'Quarantine', 'Outward (replacement)', 'ACCTS Credit / debit note']"
    />
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Case</th>
                    <th>Invoice</th>
                    <th>Customer</th>
                    <th>Product · batch</th>
                    <th class="num">Qty</th>
                    <th>Condition</th>
                    <th>Progress</th>
                    <th>Accounts</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($cases as $case)
                    <tr wire:key="rr-{{ $case->id }}">
                        <td class="gr-mono">{{ $case->case_no }}</td>
                        <td class="gr-mono">{{ $case->invoice?->invoice_number ?: '—' }}</td>
                        <td><b>{{ $case->customer_name }}</b></td>
                        <td>{{ $case->product_label }}@if ($case->batch_label) · {{ $case->batch_label }}@endif</td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) $case->qty, 3, '.', ''), '0'), '.') }}</td>
                        <td><span class="gr-pill warn">{{ ucfirst($case->condition) }}</span></td>
                        <td>
                            <div class="inv-stepper" title="{{ $stages[$case->stageIndex()] }}">
                                @foreach ($stages as $i => $label)
                                    <span class="st {{ $i < $case->stageIndex() ? 'd' : ($i === $case->stageIndex() ? 'c' : '') }}"><i></i></span>
                                @endforeach
                            </div>
                            <div class="gr-quiet">{{ $stages[$case->stageIndex()] }}</div>
                        </td>
                        <td class="gr-muted">
                            @if ($case->note)
                                {{ $case->note->note_number ?? ('#'.$case->note_id) }}
                            @else
                                {{ $case->accounts_adjustment === 'none' ? '—' : ucfirst($case->accounts_adjustment).' note' }}
                            @endif
                        </td>
                        <td style="white-space:nowrap;text-align:right">
                            @if ($case->stage !== 'closed')
                                @can('inventory.edit')
                                    <button type="button" class="gr-btn" wire:click="advance({{ $case->id }})">Next step</button>
                                @endcan
                            @endif
                            @if ($case->accounts_adjustment !== 'none' && $case->invoice_id && ! $case->note_id)
                                @can('accounts.view')
                                    <a class="gr-btn" href="{{ route('accounts.notes', ['invoice' => $case->invoice_id, 'return_case' => $case->id, 'type' => $case->accounts_adjustment === 'debit' ? 'DEBIT' : 'CREDIT']) }}">Raise {{ $case->accounts_adjustment }} note</a>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="gr-muted">No return cases yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="gr-quiet" style="margin-top:14px">Flow: return logged against the invoice, then received, inspected, verified, replaced, and closed. Raising a credit or debit note opens Accounts with that invoice selected, and the note number is stored on the case.</p>

    @if ($showForm)
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;max-height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <strong style="font-size:18px">New return</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('showForm', false)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body" style="min-height:0">
                <div class="inv-form">
                    <div class="f s2">
                        <label class="gr-label">Invoice</label>
                        <select class="gr-input" wire:model="invoiceId">
                            <option value="">Select…</option>
                            @foreach ($invoices as $invoice)
                                <option value="{{ $invoice->id }}">{{ $invoice->invoice_number }} · {{ $invoice->customer?->name }}</option>
                            @endforeach
                        </select>
                        @error('invoiceId') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">Product</label>
                        <input class="gr-input" wire:model="productLabel">
                        @error('productLabel') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">Batch dispatched</label>
                        <input class="gr-input" wire:model="batchLabel">
                    </div>
                    <div>
                        <label class="gr-label">Return qty</label>
                        <input class="gr-input" type="number" step="0.001" wire:model="qty">
                        @error('qty') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">Condition</label>
                        <select class="gr-input" wire:model="condition">
                            @foreach (['good', 'damaged', 'leaking', 'wrong product', 'quality issue', 'expired'] as $option)
                                <option value="{{ $option }}">{{ ucfirst($option) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="s2">
                        <label class="gr-label">Reason</label>
                        <input class="gr-input" wire:model="reason">
                        @error('reason') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">Replacement needed</label>
                        <select class="gr-input" wire:model="replacementNeeded">
                            <option value="1">Yes</option>
                            <option value="0">No</option>
                        </select>
                    </div>
                    <div>
                        <label class="gr-label">Accounts adjustment</label>
                        <select class="gr-input" wire:model="accountsAdjustment">
                            <option value="credit">Credit note</option>
                            <option value="debit">Debit note</option>
                            <option value="none">None</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="inv-drawer-foot">
                <button type="button" class="gr-btn" wire:click="$set('showForm', false)">Cancel</button>
                <button type="button" class="gr-btn primary" wire:click="save">Log return</button>
            </div>
        </aside>
    @endif
</section>

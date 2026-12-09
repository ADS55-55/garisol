<section class="gr-content">
    @php $isDebit = $type === 'debit'; @endphp
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">{{ $isDebit ? 'Debit Notes' : 'Credit Notes' }}</h1>
            <p class="gr-subheading">{{ $isDebit ? 'Adjust an invoice for returns, shortages, damages, or bounce charges. Evidence is required.' : 'Reduce what a customer owes. Approval comes first.' }}</p>
        </div>
        @if ($canCreate)
            <button type="button" class="gr-btn primary" wire:click="openModal"><i data-lucide="plus"></i> New {{ $isDebit ? 'debit' : 'credit' }} note</button>
        @endif
    </div>
    <x-inv-links
        :uses="['OPS Invoices', 'INV Return cases', 'CTRL Note series']"
        :feeds="['CMD Approvals', 'Customer ledger', 'Receivables', 'Tally export']"
    />
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif

    <div class="inv-toolbar">
        <input class="gr-input" style="max-width:240px" placeholder="Note, invoice, customer…" wire:model.live.debounce.300ms="search">
    </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Note</th><th>Date</th><th>Against invoice</th><th>Customer</th><th>Reason</th><th class="num">Amount (incl. GST)</th><th>Approval</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $note)
                    <tr wire:key="note-{{ $note->id }}">
                        <td class="gr-mono">{{ str_starts_with((string) $note->note_number, 'TMP-') ? 'Pending number' : $note->note_number }}</td>
                        <td>{{ $note->created_at?->timezone('Asia/Kolkata')->format('d M Y') }}</td>
                        <td class="gr-mono">
                            @if ($note->invoice)
                                <a href="{{ route('ops.invoices.show', $note->invoice) }}">{{ $note->invoice->invoice_number }}</a>
                            @endif
                        </td>
                        <td><b>{{ $note->customer?->name }}</b></td>
                        <td class="gr-muted">{{ \Illuminate\Support\Str::limit($note->reason, 80) }}</td>
                        <td class="num">{{ format_inr($note->totalAmount()) }}</td>
                        <td>
                            <span class="gr-pill {{ $note->status === 'APPROVED' ? '' : ($note->status === 'REJECTED' ? 'danger' : 'warn') }}">{{ str_replace('_', ' ', (string) $note->status) }}</span>
                            @if ($note->approval_request_id)<span class="gr-mono gr-quiet">#{{ $note->approval_request_id }}</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="gr-muted">No {{ $isDebit ? 'debit' : 'credit' }} notes yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$items" />

    @if ($showModal || $errors->isNotEmpty())
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;max-height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <strong style="font-size:18px">New {{ $isDebit ? 'debit' : 'credit' }} note</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body" style="min-height:0">
                @error('reason') <div class="gr-error">{{ $message }}</div> @enderror
                @error('invoice_id') <div class="gr-error">{{ $message }}</div> @enderror
                @error('evidence') <div class="gr-error">{{ $message }}</div> @enderror
                @if ($returnCaseId)
                    <p class="gr-quiet" style="margin-bottom:10px">Linked return case #{{ $returnCaseId }}</p>
                @endif
                @if ($selectedInvoice)
                    <div class="gr-card" style="margin-bottom:12px">
                        <b class="gr-mono">{{ $selectedInvoice->invoice_number }}</b>
                        · {{ $selectedInvoice->customer?->name }}
                        · balance {{ format_inr($selectedInvoice->balance) }}
                        <button type="button" class="gr-btn" wire:click="$set('form.invoice_id', null)">Change</button>
                    </div>
                @else
                    <label class="gr-label">Against invoice</label>
                    <input class="gr-input" wire:model.live.debounce.300ms="invoiceSearch" placeholder="Search invoice number or customer…">
                    <div class="gr-table-wrap" style="margin-top:8px;max-height:180px;overflow:auto">
                        <table class="gr-table">
                            <tbody>
                                @forelse ($invoiceOptions as $invoice)
                                    <tr style="cursor:pointer" wire:click="selectInvoice({{ $invoice->id }})" wire:key="invopt-{{ $invoice->id }}">
                                        <td class="gr-mono">{{ $invoice->invoice_number }}</td>
                                        <td>{{ $invoice->customer?->name }}</td>
                                        <td class="num">{{ format_inr($invoice->balance) }}</td>
                                    </tr>
                                @empty
                                    <tr><td class="gr-muted">Type at least two characters.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif
                <div class="inv-form" style="margin-top:12px">
                    <div>
                        <label class="gr-label">Amount (taxable)</label>
                        <input class="gr-input" type="number" step="0.01" wire:model="form.amount">
                    </div>
                    <div>
                        <label class="gr-label">GST amount</label>
                        <input class="gr-input" type="number" step="0.01" wire:model="form.gst_amount">
                    </div>
                    <div class="s2">
                        <label class="gr-label">Reason</label>
                        <textarea class="gr-input" rows="3" wire:model="form.reason"></textarea>
                    </div>
                    <div class="s2">
                        <label class="gr-label">{{ $isDebit ? 'Evidence (required)' : 'Supporting documents' }}</label>
                        <input type="file" class="gr-input" wire:model="evidence" multiple accept=".pdf,.jpg,.jpeg,.png,.webp">
                        @error('evidence.*') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                </div>
                <p class="gr-quiet" style="margin-top:12px">This goes to {{ $isDebit ? 'DEBIT_NOTE' : 'CREDIT_NOTE' }} approval. The number, the ledger, and the invoice balance change only after final approval.</p>
            </div>
            <div class="inv-drawer-foot">
                <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                <button type="button" class="gr-btn primary" wire:click="save">Submit for approval</button>
            </div>
        </aside>
    @endif
</section>

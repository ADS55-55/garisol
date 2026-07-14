<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <h1 class="gr-heading">Credit / Debit Notes</h1>
            <p class="gr-subheading">Raise against an invoice — approval issues the CN/DN number and adjusts the ledger.</p>
        </div>
        @if ($canCreate)
            <button type="button" class="gr-btn primary" wire:click="openModal">+ New note</button>
        @endif
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <x-data-table-toolbar :search="$search" :per-page="$perPage" />

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Note #</th>
                    <th>Type</th>
                    <th>Invoice</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>GST</th>
                    <th>Status</th>
                    <th>Reason</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $note)
                    <tr>
                        <td class="gr-mono">{{ str_starts_with($note->note_number, 'TMP-') ? '—' : $note->note_number }}</td>
                        <td><span class="gr-pill {{ $note->type === \App\Enums\NoteType::CREDIT ? '' : 'warn' }}">{{ $note->type?->value }}</span></td>
                        <td class="gr-mono">
                            @if ($note->invoice)
                                <a href="{{ route('ops.invoices.show', $note->invoice) }}" style="color:var(--green-light)">{{ $note->invoice->invoice_number }}</a>
                            @endif
                        </td>
                        <td>{{ $note->customer?->name }}</td>
                        <td class="gr-mono">{{ format_inr($note->amount) }}</td>
                        <td class="gr-mono">{{ format_inr($note->gst_amount) }}</td>
                        <td>
                            <span class="gr-pill {{ $note->status === 'APPROVED' ? '' : ($note->status === 'REJECTED' ? 'danger' : 'warn') }}">{{ $note->status }}</span>
                            @if ($note->approval_request_id)
                                <a href="{{ route('command.approvals') }}?selected={{ $note->approval_request_id }}" class="gr-quiet" style="font-size:11px;margin-left:6px">Approval</a>
                            @endif
                        </td>
                        <td style="max-width:220px;font-size:12px" class="gr-muted">{{ \Illuminate\Support\Str::limit($note->reason, 80) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="gr-muted">No notes yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$items" />

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head">
                    <strong>New credit / debit note</strong>
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Close</button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    @error('reason') <div class="gr-error">{{ $message }}</div> @enderror
                    @error('invoice_id') <div class="gr-error">{{ $message }}</div> @enderror

                    @if ($selectedInvoice)
                        <div class="gr-card" style="padding:12px">
                            Invoice <span class="gr-mono">{{ $selectedInvoice->invoice_number }}</span>
                            · {{ $selectedInvoice->customer?->name }}
                            · Bal {{ format_inr($selectedInvoice->balance) }}
                            <button type="button" class="gr-btn" style="height:28px;margin-left:8px" wire:click="$set('form.invoice_id', null)">Change</button>
                        </div>
                    @else
                        <div>
                            <label class="gr-label">Invoice</label>
                            <input class="gr-input" wire:model.live.debounce.300ms="invoiceSearch" placeholder="Search invoice # or customer…">
                            <div class="gr-table-wrap" style="margin-top:8px;max-height:160px;overflow:auto">
                                <table class="gr-table">
                                    <tbody>
                                        @forelse ($invoiceOptions as $inv)
                                            <tr style="cursor:pointer" wire:click="selectInvoice({{ $inv->id }})">
                                                <td class="gr-mono">{{ $inv->invoice_number }}</td>
                                                <td>{{ $inv->customer?->name }}</td>
                                                <td class="gr-mono">{{ format_inr($inv->balance) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td class="gr-muted">Type to search…</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
                        <div>
                            <label class="gr-label">Type</label>
                            <select class="gr-input" wire:model="form.type">
                                @foreach ($types as $type)
                                    <option value="{{ $type->value }}">{{ $type->value }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="gr-label">Amount</label>
                            <input type="number" step="0.01" class="gr-input" wire:model="form.amount">
                        </div>
                        <div>
                            <label class="gr-label">GST amount</label>
                            <input type="number" step="0.01" class="gr-input" wire:model="form.gst_amount">
                        </div>
                    </div>
                    <div>
                        <label class="gr-label">Reason</label>
                        <textarea class="gr-input" wire:model="form.reason" rows="3"></textarea>
                    </div>
                    <div>
                        <label class="gr-label">Evidence (optional)</label>
                        <input type="file" class="gr-input" wire:model="evidence" multiple accept=".pdf,.jpg,.jpeg,.png,.webp">
                        @error('evidence.*') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save" wire:loading.attr="disabled">Submit for approval</button>
                </div>
            </div>
        </div>
    @endif
</section>

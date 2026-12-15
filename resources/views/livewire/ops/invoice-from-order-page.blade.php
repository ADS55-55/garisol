<section class="gr-content">
    <div style="margin-bottom:16px">
        <a href="{{ route('ops.invoicing') }}" class="gr-btn"><i data-lucide="arrow-left"></i> Back</a>
    </div>

    @if ($flash)
        <div class="gr-flash" style="display:flex;justify-content:space-between;align-items:center;gap:12px">
            <span>{{ $flash }}</span>
            @if ($readyId)
                <a href="{{ route('ops.invoices.pdf', $readyId) }}" class="gr-btn sm primary">Download PDF</a>
            @endif
        </div>
    @endif
    @error('qty') <div class="gr-error" style="margin-bottom:12px">{{ $message }}</div> @enderror

    <div class="gr-card" style="margin-bottom:14px">
        <div class="gr-mono" style="color:var(--green-light)">{{ $order->so_number }}</div>
        <div style="font-size:22px;font-weight:650;margin-top:4px">{{ $order->customer?->name }}</div>
        <p class="gr-quiet" style="margin:6px 0 14px">
            {{ rtrim(rtrim(number_format($invoicedQty, 3, '.', ''), '0'), '.') }} invoiced
            · {{ rtrim(rtrim(number_format($pendingQty, 3, '.', ''), '0'), '.') }} left
            of {{ rtrim(rtrim(number_format($orderedQty, 3, '.', ''), '0'), '.') }}
        </p>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="num">Ordered</th>
                        <th class="num">Invoiced</th>
                        <th class="num">Left</th>
                        <th class="num">This invoice</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr wire:key="inv-line-{{ $row['line']->id }}">
                            <td>
                                <div style="font-weight:650">{{ $row['line']->product?->name }}</div>
                                <div class="gr-quiet" style="font-size:11px">{{ $row['line']->product?->item_code }}</div>
                            </td>
                            <td class="num">{{ rtrim(rtrim(number_format((float) $row['line']->qty, 3, '.', ''), '0'), '.') }}</td>
                            <td class="num">{{ rtrim(rtrim(number_format($row['invoiced'], 3, '.', ''), '0'), '.') }}</td>
                            <td class="num">{{ rtrim(rtrim(number_format($row['pending'], 3, '.', ''), '0'), '.') }}</td>
                            <td class="num">
                                @if ($row['pending'] > 0 && ! $previewing)
                                    <input class="gr-input iq-qty" style="width:100px" type="number" step="0.001" min="0" wire:model.live="qty.{{ $row['line']->id }}">
                                @elseif ($row['pending'] > 0)
                                    {{ rtrim(rtrim(number_format((float) ($qty[$row['line']->id] ?? 0), 3, '.', ''), '0'), '.') }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($canCreate && $pendingQty > 0 && ! $previewing)
            <div style="margin-top:14px;display:flex;justify-content:flex-end">
                <button type="button" class="gr-btn primary" wire:click="preview">Create invoice</button>
            </div>
        @endif
    </div>

    @if ($previewing && $draft)
        <div class="gr-card" style="margin-bottom:14px">
            <div class="gr-between" style="margin-bottom:12px">
                <div class="po-card-label" style="margin:0">Preview</div>
                <button type="button" class="gr-btn" wire:click="closePreview">Back</button>
            </div>
            <p class="gr-quiet" style="margin:0 0 12px">{{ $order->customer?->name }} · {{ $order->so_number }}. Change the quantity, then finalize.</p>
            @if ($draft['error'])
                <div class="gr-error" style="margin-bottom:10px">{{ $draft['error'] }}</div>
            @endif
                <table class="gr-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th class="num">Qty</th>
                            <th class="num">Rate</th>
                            <th class="num">Taxable</th>
                            <th class="num">Line total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @continue($row['pending'] <= 0)
                            @php
                                $shown = collect($draft['lines'])->first(fn ($line) => $line['line']->id === $row['line']->id);
                            @endphp
                            <tr>
                                <td>{{ $row['line']->product?->name }}</td>
                                <td class="num"><input class="gr-input iq-qty" style="width:100px" type="number" step="0.001" min="0" wire:model.live="qty.{{ $row['line']->id }}"></td>
                                <td class="num">{{ format_inr($row['line']->rate) }}</td>
                                <td class="num">{{ $shown ? format_inr($shown['taxable']) : '—' }}</td>
                                <td class="num">{{ $shown ? format_inr($shown['total']) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div style="margin-top:12px;display:grid;gap:4px;justify-items:end">
                    <span>Taxable {{ format_inr($draft['taxable']) }}</span>
                    @if (($draft['mode'] ?? '') === 'none')
                        <span>No tax</span>
                    @elseif ($draft['intra'] && ($draft['mode'] ?? 'cgst_sgst') !== 'igst')
                        <span>CGST {{ format_inr($draft['cgst']) }} · SGST {{ format_inr($draft['sgst']) }}</span>
                    @else
                        <span>IGST {{ format_inr($draft['igst']) }}</span>
                    @endif
                    <strong>{{ format_inr($draft['total']) }}</strong>
                </div>
                <div style="margin-top:14px;display:flex;justify-content:flex-end">
                    <button type="button" class="gr-btn primary" wire:click="finalize" @disabled($draft['error'])>Finalize invoice</button>
                </div>
        </div>
    @endif

    <div class="gr-card">
        <div class="po-card-label">Done before</div>
        @forelse ($order->invoices as $invoice)
            <div style="padding:12px 0;border-top:1px solid var(--border)" wire:key="past-{{ $invoice->id }}">
                <div class="gr-between">
                    <a href="{{ route('ops.invoices.show', $invoice) }}" class="gr-mono" style="color:var(--green-light)">{{ $invoice->invoice_number }}</a>
                    <span style="display:flex;gap:10px;align-items:center">
                        <span>{{ format_inr($invoice->grand_total) }}</span>
                        <a href="{{ route('ops.invoices.pdf', $invoice) }}" class="gr-btn sm">PDF</a>
                    </span>
                </div>
                <div class="gr-quiet" style="font-size:12px;margin-top:2px">{{ $invoice->invoice_date?->format('d M Y') }}</div>
                @foreach ($invoice->lines as $line)
                    <div class="gr-between" style="font-size:13px;margin-top:6px">
                        <span>{{ $line->product?->name ?? 'Line' }}</span>
                        <span class="gr-mono">{{ rtrim(rtrim(number_format((float) $line->qty, 3, '.', ''), '0'), '.') }} {{ $line->uom }}</span>
                    </div>
                @endforeach
            </div>
        @empty
            <p class="gr-muted" style="margin:8px 0 0">Nothing has been invoiced on this order yet.</p>
        @endforelse
    </div>
</section>

<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <div class="gr-row" style="gap:8px;margin-bottom:6px">
                <span class="gr-mono gr-quiet">{{ $sourceDispatch->dispatch_number }}</span>
                <span class="gr-pill">{{ $sourceDispatch->salesOrder?->so_number }}</span>
            </div>
            <h1 class="gr-heading">Create Invoice</h1>
            <p class="gr-subheading">{{ $customer?->name }} · {{ $intra ? 'CGST + SGST (intra-state)' : 'IGST (inter-state)' }}</p>
        </div>
        <a href="{{ route('ops.invoices') }}" class="gr-btn">All invoices</a>
    </div>

    @error('invoice_date') <div class="gr-flash" style="border-color:rgba(220,90,90,.45)">{{ $message }}</div> @enderror

    <div class="gr-card" style="margin-bottom:16px;display:grid;gap:12px">
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px">
            <div>
                <label class="gr-label">Invoice date</label>
                <input type="date" class="gr-input" wire:model="invoice_date">
            </div>
            <div>
                <label class="gr-label">Due (tax)</label>
                <input class="gr-input" disabled style="opacity:.75"
                       value="{{ $cash_sale ? 'Same day (cash)' : ($creditDays.' days → '. \Illuminate\Support\Carbon::parse($invoice_date ?: now())->addDays($creditDays)->format('d M Y')) }}">
            </div>
            <div>
                <label class="gr-label">Place of supply</label>
                <input class="gr-input" disabled style="opacity:.75" value="State {{ $customer?->state_code }}">
            </div>
        </div>

        <label class="gr-row" style="font-size:13px">
            <input type="checkbox" class="gr-check" wire:model.live="cash_sale"> Cash sale (immediate receipt → PAID)
        </label>

        @if ($cash_sale)
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px">
                <div>
                    <label class="gr-label">Payment mode</label>
                    <select class="gr-input" wire:model="payment_mode">
                        @foreach ($modes as $mode)
                            <option value="{{ $mode->value }}">{{ $mode->value }}</option>
                        @endforeach
                    </select>
                    @error('payment_mode') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="gr-label">Reference no</label>
                    <input class="gr-input" wire:model="reference_no">
                </div>
                <div>
                    <label class="gr-label">Bank / cheque date</label>
                    <div class="gr-row">
                        <input class="gr-input" wire:model="bank_name" placeholder="Bank">
                        <input type="date" class="gr-input" style="width:140px" wire:model="cheque_date">
                    </div>
                </div>
            </div>
        @endif

        <div>
            <label class="gr-label">Remarks</label>
            <input class="gr-input" wire:model="remarks">
        </div>
    </div>

    <div class="gr-table-wrap" style="margin-bottom:16px">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>HSN</th>
                    <th>Qty</th>
                    <th>Rate</th>
                    <th>Taxable</th>
                    <th>GST %</th>
                    <th>GST</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($preview['lines'] as $line)
                    <tr>
                        <td>
                            <div style="font-weight:600">{{ $line['name'] }}</div>
                            <div class="gr-mono gr-quiet" style="font-size:11px">{{ $line['item_code'] }}</div>
                        </td>
                        <td class="gr-mono">{{ $line['hsn_code'] }}</td>
                        <td class="gr-mono">{{ rtrim(rtrim(number_format($line['qty'], 3, '.', ''), '0'), '.') }} {{ $line['uom'] }}</td>
                        <td class="gr-mono">{{ format_inr($line['rate']) }}</td>
                        <td class="gr-mono">{{ format_inr($line['taxable']) }}</td>
                        <td class="gr-mono">{{ $line['gst_rate_pct'] }}%</td>
                        <td class="gr-mono">{{ format_inr($line['gst']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="gr-card gr-between" style="align-items:flex-end">
        <div style="font-size:13px">
            <div>Taxable <strong>{{ format_inr($preview['taxable']) }}</strong></div>
            @if ($intra)
                <div>CGST <strong>{{ format_inr($preview['cgst']) }}</strong> · SGST <strong>{{ format_inr($preview['sgst']) }}</strong></div>
            @else
                <div>IGST <strong>{{ format_inr($preview['igst']) }}</strong></div>
            @endif
            <div style="font-size:18px;margin-top:6px">Grand <strong>{{ format_inr($preview['grand']) }}</strong></div>
            <div class="gr-muted" style="font-size:11px;margin-top:4px">{{ amount_in_words($preview['grand']) }}</div>
        </div>
        <button type="button" class="gr-btn primary" wire:click="save" wire:loading.attr="disabled">
            {{ $cash_sale ? 'Post cash invoice' : 'Post tax invoice' }}
        </button>
    </div>
</section>

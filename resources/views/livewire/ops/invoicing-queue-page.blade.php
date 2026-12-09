<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Invoicing Queue</h1>
            <p>Approved orders with a quantity still to invoice. Partial quantities are allowed. Fully invoiced orders move to the dispatch queue.</p>
        </div>
        <select class="gr-input" wire:model.live="sort" style="width:180px">
            <option value="age">Oldest first</option>
            <option value="value">Highest value</option>
            <option value="date">Order date</option>
        </select>
    </div>
    @if ($flash)
        <div class="gr-card" style="margin-bottom:12px">{{ $flash }}</div>
    @endif
    @forelse ($rows as $row)
        @php $order = $row['order']; @endphp
        <div class="gr-card" style="margin-bottom:12px">
            <div class="gr-between">
                <div>
                    <b>{{ $order->so_number }}</b> · {{ $order->customer?->name }}
                    <span class="gr-quiet">· {{ $row['age'] }}d old · un-invoiced {{ format_inr($row['pending_value']) }}</span>
                </div>
                @if ($canCreate)
                    <button type="button" class="gr-btn primary" wire:click="invoice({{ $order->id }})">Create invoice</button>
                @endif
            </div>
            @error('qty.'.$order->id) <div class="gr-error">{{ $message }}</div> @enderror
            <table class="gr-table" style="margin-top:8px">
                <thead><tr><th>Product</th><th class="num">Ordered</th><th class="num">Invoiced</th><th class="num">Pending</th><th class="num">This invoice</th></tr></thead>
                <tbody>
                    @foreach ($row['lines'] as $line)
                        <tr>
                            <td>{{ $line['line']->product?->name }}</td>
                            <td class="num">{{ $line['line']->qty }}</td>
                            <td class="num">{{ $line['invoiced'] }}</td>
                            <td class="num">{{ $line['pending'] }}</td>
                            <td class="num"><input class="gr-input" style="width:110px" type="number" step="0.001" wire:model="qty.{{ $order->id }}.{{ $line['line']->id }}"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <div class="gr-card">No approved orders are waiting for an invoice.</div>
    @endforelse
</section>

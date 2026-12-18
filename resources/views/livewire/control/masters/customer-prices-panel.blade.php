<div>
    <p class="gr-muted" style="font-size:12px;margin-top:0">Historical special rates. Selling is quoted on the order, above the Control buyer base.</p>

    <x-data-table-toolbar :search="$search" :per-page="$perPage" />

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Product</th>
                    <th class="gr-sortable" wire:click="sortBy('special_rate')">Special rate</th>
                    <th>Δ% vs standard</th>
                    <th>Valid</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($prices as $price)
                    @php
                        $standard = (float) ($price->product?->standard_price ?? 0);
                        $delta = $standard > 0
                            ? round((((float) $price->special_rate - $standard) / $standard) * 100, 2)
                            : null;
                    @endphp
                    <tr>
                        <td>
                            <div style="font-weight:600">{{ $price->customer?->name }}</div>
                            <div class="gr-quiet gr-mono" style="font-size:11px">{{ $price->customer?->customer_code }}</div>
                        </td>
                        <td>
                            <div>{{ $price->product?->name }}</div>
                            <div class="gr-quiet gr-mono" style="font-size:11px">{{ $price->product?->item_code }}</div>
                        </td>
                        <td>{{ format_inr($price->special_rate) }}</td>
                        <td>
                            @if ($delta === null)
                                —
                            @elseif ($delta < 0)
                                <span class="gr-positive">{{ $delta }}%</span>
                            @elseif ($delta > 0)
                                <span class="gr-negative">+{{ $delta }}%</span>
                            @else
                                <span class="gr-muted">0%</span>
                            @endif
                        </td>
                        <td class="gr-muted" style="font-size:12px">
                            {{ $price->valid_from?->format('d M Y') }}
                            →
                            {{ $price->valid_to?->format('d M Y') ?? 'open' }}
                        </td>
                        <td><span class="gr-pill">{{ $price->status?->value }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="gr-muted">No customer price lists yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$prices" />
</div>

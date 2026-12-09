<section class="buyer-page">
    <div class="buyer-hero">
        <div>
            <h1 class="buyer-title">Product list</h1>
            <p class="buyer-sub">Your effective rates (special rate when active, else standard).</p>
        </div>
        <div class="leads-search-wrap" style="min-width:260px">
            <i data-lucide="search"></i>
            <input type="search" class="leads-search" placeholder="Search products…" wire:model.live.debounce.300ms="search">
        </div>
    </div>

    <div class="buyer-panel">
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Product</th>
                        <th>Your rate</th>
                        <th>Source</th>
                        <th>GST %</th>
                        <th>Files</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php $rate = $rates[$product->id] ?? null; @endphp
                        <tr>
                            <td class="gr-mono">{{ $product->item_code }}</td>
                            <td style="font-weight:600">{{ $product->name }}</td>
                            <td class="gr-mono" style="color:var(--green-light)">{{ format_inr($rate['effective_price'] ?? 0) }}</td>
                            <td><span class="gr-pill">{{ ($rate['source'] ?? 'standard') === 'special' ? 'Special' : 'Standard' }}</span></td>
                            <td class="gr-mono" data-label="GST">{{ rtrim(rtrim(number_format((float) $product->gst_rate_pct, 2), '0'), '.') }}%</td>
                            <td data-label="Files">
                                @if ($product->getFirstMedia('msds'))
                                    <a href="{{ route('buyer.products.file', [$product, 'msds']) }}">MSDS</a>
                                @endif
                                @if ($product->getFirstMedia('spec_sheet') || $product->documents->contains(fn ($doc) => str_contains(strtolower($doc->label), 'spec')))
                                    <a href="{{ route('buyer.products.file', [$product, 'spec']) }}">Spec sheet</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="gr-muted" style="text-align:center;padding:28px">No products found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-data-table-pagination :paginator="$products" />
    </div>
</section>

<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Alerts</h1>
            <p class="gr-subheading">Everything in stock that needs someone to act. Limits come from Control → Settings.</p>
        </div>
        @can('inventory.approve')
            <button type="button" class="gr-btn" wire:click="sweep">Run expiry check</button>
        @endcan
    </div>
    <x-inv-links
        :uses="['CTRL Settings (thresholds)', 'Products (reorder, shelf life)']"
        :feeds="['CMD Action inbox', 'Notifications', 'RPT']"
    />
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="inv-alert-grid">
        @foreach ($cards as $card)
            <button type="button" class="gr-card inv-alert" wire:click="$set('focus', '{{ $card['key'] }}')">
                <div class="top">
                    <span class="gr-pill {{ $card['tone'] }}">{{ $card['count'] }}</span>
                </div>
                <div class="lb">{{ $card['label'] }}</div>
                <div class="gr-quiet">{{ $card['hint'] }}</div>
            </button>
        @endforeach
    </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Detail</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($list as $item)
                    <tr>
                        <td><span class="gr-pill {{ $item['tone'] }}">{{ $item['type'] }}</span></td>
                        <td>{{ $item['detail'] }}</td>
                        <td style="text-align:right"><a class="gr-btn" href="{{ $item['href'] }}">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="gr-muted">No alerts. Stock is inside the limits set in Control.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

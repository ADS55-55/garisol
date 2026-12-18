<section class="gr-content cust-page">
    <div class="rcv-book-bar">
        <div class="rcv-seg">
            <span>View</span>
            <button type="button" class="{{ $groupBy === 'customer' ? 'is-on' : '' }}" wire:click="setGroup('customer')">By customer</button>
            <button type="button" class="{{ $groupBy === 'salesperson' ? 'is-on' : '' }}" wire:click="setGroup('salesperson')">By salesperson</button>
        </div>
        <div class="rcv-seg">
            <span>Order</span>
            <button type="button" class="{{ $sort === 'outstanding' ? 'is-on' : '' }}" wire:click="setSort('outstanding')">Most outstanding</button>
            <button type="button" class="{{ $sort === 'oldest' ? 'is-on' : '' }}" wire:click="setSort('oldest')">Oldest invoice</button>
        </div>
        <div class="leads-search-wrap">
            <i data-lucide="search"></i>
            <input type="search" class="leads-search" placeholder="{{ $groupBy === 'salesperson' ? 'Search salesperson or customer…' : 'Search customer…' }}" wire:model.live.debounce.300ms="search">
        </div>
        <button type="button" class="gr-btn" wire:click="export"><i data-lucide="file-output"></i> Export</button>
    </div>

    <div class="rcv-board">
        @if ($groupBy === 'salesperson')
            @forelse ($people as $person)
                <article class="rcv-person" wire:key="sp-{{ md5($person['key']) }}">
                    <header class="rcv-person-head">
                        <span class="rcv-rank {{ $loop->first ? 'is-top' : '' }}">{{ $loop->iteration }}</span>
                        <div>
                            <strong>{{ $person['label'] }}</strong>
                            <small>{{ $person['count'] }} {{ $person['count'] === 1 ? 'customer' : 'customers' }} to collect · largest is {{ $person['top'] }}</small>
                        </div>
                        <b>{{ format_inr($person['total']) }}</b>
                    </header>
                    <div class="rcv-nest">
                        @foreach ($person['customers'] as $row)
                            @include('livewire.ops.partials.receivable-book-card', ['row' => $row, 'hideOwner' => true])
                        @endforeach
                    </div>
                </article>
            @empty
                <div class="leads-empty">
                    <div class="gr-kpi-label">No open balances</div>
                    <p class="gr-muted" style="margin:6px 0 0;font-size:13px">Nothing matches this search.</p>
                </div>
            @endforelse
        @else
            @forelse ($rows as $row)
                @include('livewire.ops.partials.receivable-book-card', ['row' => $row, 'rank' => $loop->iteration])
            @empty
                <div class="leads-empty">
                    <div class="gr-kpi-label">No open balances</div>
                    <p class="gr-muted" style="margin:6px 0 0;font-size:13px">Nothing matches this search.</p>
                </div>
            @endforelse
        @endif
    </div>
</section>

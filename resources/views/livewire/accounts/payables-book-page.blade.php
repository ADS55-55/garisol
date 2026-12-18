<section class="gr-content cust-page">
    <div class="rcv-book-bar">
        <div class="leads-search-wrap">
            <i data-lucide="search"></i>
            <input type="search" class="leads-search" placeholder="Search supplier or GRN…" wire:model.live.debounce.300ms="search">
        </div>
    </div>

    <div class="rcv-board">
        @forelse ($people as $person)
            <article class="rcv-person" wire:key="sup-{{ $person['supplier_id'] }}">
                <header class="rcv-person-head">
                    <span class="rcv-rank {{ $loop->first ? 'is-top' : '' }}">{{ $loop->iteration }}</span>
                    <div>
                        <strong>{{ $person['label'] }}</strong>
                        <small>{{ $person['count'] }} {{ $person['count'] === 1 ? 'GRN' : 'GRNs' }} still open</small>
                    </div>
                    <b>{{ format_inr($person['total']) }}</b>
                </header>
                <div class="rcv-nest">
                    @foreach ($person['grns'] as $grn)
                        <article class="rcv-line is-nested">
                            <div class="rcv-line-who">
                                <strong>{{ $grn['number'] }}</strong>
                                <small>{{ $grn['invoice'] ?: 'No supplier invoice' }}{{ $grn['date'] ? ' · '.$grn['date'] : '' }}</small>
                            </div>
                            <div class="rcv-line-due">
                                <b>{{ format_inr($grn['open']) }}</b>
                            </div>
                            @can('accounts.create')
                                <div class="rcv-line-actions">
                                    <a class="gr-btn primary sm" href="{{ route('accounts.payables.grn', ['supplier' => $person['supplier_id']]) }}">Pay</a>
                                </div>
                            @endcan
                        </article>
                    @endforeach
                </div>
            </article>
        @empty
            <div class="leads-empty">
                <div class="gr-kpi-label">Nothing owed</div>
                <p class="gr-muted" style="margin:6px 0 0;font-size:13px">Posted GRNs that are still unpaid show up here.</p>
            </div>
        @endforelse
    </div>
</section>

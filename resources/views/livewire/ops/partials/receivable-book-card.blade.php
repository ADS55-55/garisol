<article class="rcv-line" wire:key="book-{{ $row['key'] }}-{{ $rank ?? 'n' }}">
    @if (! empty($rank))
        <span class="rcv-rank {{ $rank === 1 ? 'is-top' : '' }}">{{ $rank }}</span>
    @endif
    <div class="rcv-line-who">
        @if (! empty($row['customer_id']))
            <a href="{{ route('accounts.ledger', ['customer' => $row['customer_id']]) }}"><strong>{{ $row['label'] }}</strong></a>
        @else
            <strong>{{ $row['label'] }}</strong>
        @endif
        <small>
            @if (empty($hideOwner))
                {{ $row['owner'] ?? 'Unassigned' }}
            @endif
            @if (($row['bounces'] ?? 0) > 0)
                <span class="gr-pill danger">{{ $row['bounces'] }} bounces</span>
            @endif
        </small>
    </div>
    <div class="rcv-ages">
        @foreach (['b0_15' => '0–15', 'b16_30' => '16–30', 'b31_60' => '31–60', 'b60' => '60+'] as $key => $label)
            <span class="{{ $key === 'b60' && $row[$key] > 0 ? 'is-hot' : '' }}">
                <em>{{ $label }}</em>
                {{ $row[$key] > 0 ? format_inr_short($row[$key]) : '—' }}
            </span>
        @endforeach
    </div>
    <div class="rcv-line-due">
        <b>{{ format_inr($row['total']) }}</b>
        <small>{{ $row['oldest'] === '—' ? 'No overdue invoice' : $row['oldest'] }}</small>
    </div>
    <div class="rcv-line-actions">
        @if (! empty($row['customer_id']))
            <a class="gr-btn sm" href="{{ route('accounts.ledger', ['customer' => $row['customer_id']]) }}">Ledger</a>
            @can('accounts.create')
                <a class="gr-btn primary sm" href="{{ route('accounts.receivables.collect', ['customer' => $row['customer_id']]) }}">Collect</a>
            @endcan
        @endif
    </div>
</article>

<article class="rcv-line {{ ! empty($nested) ? 'is-nested' : '' }}" wire:key="rcv-{{ $row['key'] }}-{{ ! empty($nested) ? 'n' : 'c' }}">
    @if (empty($nested))
        <span class="rcv-rank {{ ($rank ?? 1) === 1 ? 'is-top' : '' }}">{{ $rank }}</span>
    @endif
    <div class="rcv-line-who">
        <strong>{{ $row['label'] }}</strong>
        <small>
            @if (empty($nested))
                {{ $row['owner'] ?? 'Unassigned' }}
            @endif
            @if ($row['grade'])
                <span class="gr-pill">{{ $row['grade'] }}</span>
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
        <small>{{ $row['oldest'] }}</small>
    </div>
    @if (! empty($row['customer_id']))
        <div class="rcv-line-actions">
            @can('accounts.create')
                <button type="button" class="gr-btn primary sm" wire:click="startCollect({{ $row['customer_id'] }})">Collect</button>
            @endcan
            <a class="gr-btn sm" href="{{ route('accounts.ledger', ['customer' => $row['customer_id']]) }}">Ledger</a>
        </div>
    @endif
</article>

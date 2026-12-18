<tr wire:key="book-{{ $row['key'] }}-{{ ! empty($nested) ? 'n' : 'c' }}">
    <td @if (! empty($nested)) style="padding-left:28px" @endif>
        <b>{{ $row['label'] }}</b>
    </td>
    @if (empty($nested))
        <td>{{ $row['owner'] ?? '—' }}</td>
    @endif
    @foreach (['b0_15', 'b16_30', 'b31_60', 'b60'] as $key)
        <td class="num" @if ($key === 'b60' && $row[$key] > 0) style="color:var(--danger);font-weight:700" @endif>{{ $row[$key] > 0 ? format_inr($row[$key]) : '—' }}</td>
    @endforeach
    <td class="num"><b>{{ format_inr($row['total']) }}</b></td>
    <td class="gr-muted">{{ $row['oldest'] }}</td>
    <td class="num">{{ ($row['bounces'] ?? 0) > 0 ? $row['bounces'] : '0' }}</td>
    <td class="cust-actions-col">
        <div class="cust-actions">
            @if (! empty($row['customer_id']))
                @can('accounts.create')
                    <a class="gr-btn primary sm" href="{{ route('accounts.receivables.collect', ['customer' => $row['customer_id']]) }}">Collect</a>
                @endcan
                <a class="gr-btn sm" href="{{ route('accounts.ledger', ['customer' => $row['customer_id']]) }}">Ledger</a>
            @endif
        </div>
    </td>
</tr>

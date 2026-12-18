<section class="gr-content cust-page">
    <article class="tb-sheet">
        <header class="tb-banner">
            <p class="tb-company">{{ $company }}</p>
            <h2>Trial Balance</h2>
            <label class="tb-asat">
                as at
                <input type="date" wire:model.live="asOn">
            </label>
        </header>

        <table class="tb-table">
            <thead>
                <tr>
                    <th class="tb-no">No.</th>
                    <th>Particulars</th>
                    <th class="num">Debit ₹</th>
                    <th class="num tb-split">Credit ₹</th>
                </tr>
            </thead>
            <tbody>
                @php $n = 1; @endphp
                @forelse ($groups as $group)
                    @php
                        $groupDebit = round(collect($group['rows'])->sum('debit'), 2);
                        $groupCredit = round(collect($group['rows'])->sum('credit'), 2);
                    @endphp
                    <tr class="tb-group" wire:key="grp-{{ $group['title'] }}">
                        <td></td>
                        <td colspan="3">{{ $group['title'] }}</td>
                    </tr>
                    @foreach ($group['rows'] as $row)
                        <tr wire:key="tb-{{ $group['title'] }}-{{ $n }}">
                            <td class="tb-no">{{ $n }}</td>
                            <td class="tb-name">{{ $row['particular'] }}</td>
                            <td class="num">{{ $row['debit'] ? format_inr($row['debit'], false) : '' }}</td>
                            <td class="num tb-split">{{ $row['credit'] ? format_inr($row['credit'], false) : '' }}</td>
                        </tr>
                        @php $n++; @endphp
                    @endforeach
                    <tr class="tb-sub" wire:key="sub-{{ $group['title'] }}">
                        <td></td>
                        <td>Total {{ strtolower($group['title']) }}</td>
                        <td class="num">{{ $groupDebit ? format_inr($groupDebit, false) : '' }}</td>
                        <td class="num tb-split">{{ $groupCredit ? format_inr($groupCredit, false) : '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="gr-muted">No balances as on this date.</td></tr>
                @endforelse
            </tbody>
            @if ($groups !== [])
                <tfoot>
                    <tr>
                        <td></td>
                        <td>Grand total</td>
                        <td class="num">{{ format_inr($debit, false) }}</td>
                        <td class="num tb-split">{{ format_inr($credit, false) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
        @if ($groups !== [] && $balanced)
            <p class="tb-note">Debit {{ format_inr($debit, false) }} equals credit {{ format_inr($credit, false) }}.</p>
        @endif
    </article>
</section>

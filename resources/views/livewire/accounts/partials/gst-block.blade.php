<div class="gr-table-wrap">
    <table class="gr-table">
        <thead>
            <tr>
                <th>{{ $title }}</th>
                <th class="num">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach (['cgst' => 'CGST', 'sgst' => 'SGST', 'igst' => 'IGST'] as $key => $label)
                <tr>
                    <td style="font-weight:600">{{ $label }}</td>
                    <td class="num gr-mono">{{ format_inr($rows[$key]) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td style="font-weight:650">{{ $foot }}</td>
                <td class="num gr-mono" style="font-weight:650">{{ format_inr(! empty($absolute) ? abs($rows['total']) : $rows['total']) }}</td>
            </tr>
        </tfoot>
    </table>
</div>

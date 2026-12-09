<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        p { margin: 0 0 8px; color: #444; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #ddd; padding: 4px 6px; text-align: left; }
        th { font-size: 9px; text-transform: uppercase; color: #555; }
        .num { text-align: right; }
    </style>
</head>
<body>
    <h1>{{ $company['name'] ?? 'GARRISOL' }}</h1>
    <p>{{ $company['address'] ?? '' }}</p>
    <h1>{{ $report['title'] }}</h1>
    <p>{{ $report['question'] }}<br>{{ $period }} · Generated {{ now()->timezone('Asia/Kolkata')->format('d M Y H:i') }} IST</p>
    <table>
        <tr>
            @foreach ($report['columns'] as $column)
                <th class="{{ in_array($column['type'], ['money', 'number', 'percent']) ? 'num' : '' }}">{{ $column['label'] }}</th>
            @endforeach
        </tr>
        @foreach ($rows as $row)
            <tr>
                @foreach ($report['columns'] as $column)
                    <td class="{{ in_array($column['type'], ['money', 'number', 'percent']) ? 'num' : '' }}">
                        @php $value = $row[$column['key']] ?? ''; @endphp
                        @if ($column['type'] === 'money' && $value !== ''){{ format_inr((float) $value) }}@else{{ $value }}@endif
                    </td>
                @endforeach
            </tr>
        @endforeach
    </table>
</body>
</html>

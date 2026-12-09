<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1a1f1c; }
        h1 { font-size: 18px; margin: 0; color: #1f7a4c; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border-bottom: 1px solid #ccc; padding: 6px; text-align: left; }
    </style>
</head>
<body>
    <h1>{{ $company['legal_name'] ?? $company['name'] ?? 'Garrisol' }}</h1>
    <div>{{ $company['address'] ?? '' }}</div>
    <div>{{ $company['gstin'] ?? '' }}</div>
    <h2>Statement · {{ $customer->name }}</h2>
    <div>{{ $label }}</div>
    <table>
        <thead><tr><th>Date</th><th>Type</th><th>Reference</th><th>Debit</th><th>Credit</th><th>Balance</th></tr></thead>
        <tbody>
            <tr><td></td><td>Opening</td><td></td><td></td><td></td><td>{{ number_format($opening, 2) }}</td></tr>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row['date'] }}</td><td>{{ $row['type'] }}</td><td>{{ $row['ref'] }}</td>
                    <td>{{ $row['debit'] }}</td><td>{{ $row['credit'] }}</td><td>{{ $row['balance'] }}</td>
                </tr>
            @endforeach
            <tr><td></td><td>Closing</td><td></td><td></td><td></td><td>{{ number_format($closing, 2) }}</td></tr>
        </tbody>
    </table>
</body>
</html>

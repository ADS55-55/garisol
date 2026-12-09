<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        p { margin: 0 0 10px; color: #444; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border-bottom: 1px solid #ddd; padding: 6px; text-align: left; }
        .num { text-align: right; }
    </style>
</head>
<body>
    <h1>{{ $company['name'] ?? 'GARRISOL' }}</h1>
    <p>{{ $company['address'] ?? '' }}</p>
    <h1>Payslip · {{ \Illuminate\Support\Carbon::create($line->run->year, $line->run->month, 1)->format('F Y') }}</h1>
    <p>{{ $employee?->name }} · {{ $employee?->employee_code }}<br>Published {{ $line->run->published_at?->timezone('Asia/Kolkata')->format('d M Y H:i') }} IST</p>
    <table>
        <tr><th>Head</th><th class="num">Amount</th></tr>
        <tr><td>Monthly</td><td class="num">{{ format_inr($line->monthly) }}</td></tr>
        <tr><td>Paid days</td><td class="num">{{ $line->paid_days }}</td></tr>
        <tr><td>Loss of pay days</td><td class="num">{{ $line->lop_days }}</td></tr>
        <tr><td>Gross</td><td class="num">{{ format_inr($line->gross) }}</td></tr>
        <tr><td>PF (employee)</td><td class="num">{{ format_inr($line->pf_ee) }}</td></tr>
        <tr><td>ESI (employee)</td><td class="num">{{ format_inr($line->esi_ee) }}</td></tr>
        <tr><td>Professional tax</td><td class="num">{{ format_inr($line->pt) }}</td></tr>
        <tr><td><b>Net pay</b></td><td class="num"><b>{{ format_inr($line->net) }}</b></td></tr>
    </table>
</body>
</html>

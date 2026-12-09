<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Gate pass {{ $dispatch->dispatch_number }}</title>
    <style>
        body { font-family: sans-serif; color: #111; margin: 32px; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; font-size: 13px; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 24px; margin-top: 16px; font-size: 14px; }
    </style>
</head>
<body>
    <h1>Gate pass</h1>
    <div>{{ $dispatch->dispatch_number }} · {{ $dispatch->dispatch_date?->format('d M Y') }}</div>
    <div class="meta">
        <div>Customer: {{ $dispatch->salesOrder?->customer?->name }}</div>
        <div>Vehicle: {{ $dispatch->vehicle_no ?: '—' }}</div>
        <div>Transporter: {{ $dispatch->transporter ?: '—' }}</div>
        <div>Driver: {{ $dispatch->driver_name ?: '—' }} {{ $dispatch->driver_phone }}</div>
        <div>Time: {{ $dispatch->dispatched_at ?: '—' }}</div>
        <div>Priority: {{ $dispatch->delivery_priority ?: 'normal' }}</div>
    </div>
    <table>
        <thead><tr><th>Product</th><th>Batch</th><th>Qty</th></tr></thead>
        <tbody>
            @foreach ($dispatch->lines as $line)
                <tr>
                    <td>{{ $line->salesOrderLine?->product?->name }}</td>
                    <td>{{ $line->batch?->batch_no }}</td>
                    <td>{{ $line->qty }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p style="margin-top:48px">Security sign-off ____________________</p>
    <script>window.print && setTimeout(() => window.print(), 200);</script>
</body>
</html>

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
        .meta { margin-top: 16px; font-size: 14px; }
        .meta td { border: 0; padding: 4px 16px 4px 0; }
    </style>
</head>
<body>
    @unless ($forPdf ?? false)
        <div style="display:flex;justify-content:flex-end;gap:8px;margin-bottom:16px">
            <a href="{{ route('ops.dispatch.gate-pass.pdf', $dispatch) }}" style="height:34px;padding:0 14px;border:1px solid #ccc;border-radius:6px;color:#111;font-weight:600;text-decoration:none;display:inline-flex;align-items:center">Download</a>
            <button type="button" onclick="window.print()" style="height:34px;padding:0 14px;border:1px solid #1f7a4c;border-radius:6px;background:#1f7a4c;color:#fff;font-weight:600;cursor:pointer">Print</button>
        </div>
    @endunless
    <h1>Gate pass</h1>
    <div>{{ $dispatch->dispatch_number }} · {{ $dispatch->dispatch_date?->format('d M Y') }}</div>
    <table class="meta">
        <tr>
            <td>Customer: {{ $dispatch->salesOrder?->customer?->name }}</td>
            <td>Vehicle: {{ $dispatch->vehicle_no ?: '—' }}</td>
        </tr>
        <tr>
            <td>E-way bill: {{ $dispatch->eway_bill_no ?: '—' }}</td>
            <td>Transporter: {{ $dispatch->transporter ?: '—' }}</td>
        </tr>
        <tr>
            <td>Driver: {{ $dispatch->driver_name ?: '—' }} {{ $dispatch->driver_phone }}</td>
            <td>Time: {{ $dispatch->dispatched_at?->timezone('Asia/Kolkata')->format('d M Y, H:i') ?: '—' }}</td>
        </tr>
    </table>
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
</body>
</html>

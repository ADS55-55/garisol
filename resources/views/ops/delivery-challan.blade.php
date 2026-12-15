<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Delivery Challan {{ $dispatch->dispatch_number }}</title>
    <style>
        :root {
            --ink: #1a1f1c;
            --muted: #5a635e;
            --line: #c9d0cb;
            --green: #1f7a4c;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 32px;
        color: #1a1f1c;
        font-family: "IBM Plex Sans", "Segoe UI", sans-serif;
            font-size: 13px;
            line-height: 1.45;
            background: #fff;
        }
        .sheet { max-width: 820px; margin: 0 auto; }
        .toolbar { display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 20px; }
        .toolbar a, .toolbar button {
            height: 34px; padding: 0 14px; border: 1px solid var(--line); border-radius: 6px;
            background: #fff; color: var(--ink); font: inherit; font-weight: 600; cursor: pointer; text-decoration: none;
            display: inline-flex; align-items: center;
        }
        .toolbar button.primary { background: var(--green); border-color: var(--green); color: #fff; }
        h1 { margin: 0; font-size: 22px; letter-spacing: -.02em; }
        .eyebrow { color: var(--green); font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .meta { display: grid; grid-template-columns: 1.2fr 1fr; gap: 24px; margin: 22px 0 28px; }
        .box { border: 1px solid var(--line); border-radius: 8px; padding: 14px 16px; }
        .label { color: var(--muted); font-size: 10px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; margin-bottom: 4px; }
        .mono { font-family: "IBM Plex Mono", ui-monospace, monospace; }
        table { width: 100%; border-collapse: collapse; }
        th {
            text-align: left; padding: 8px 10px; border-bottom: 2px solid var(--ink);
            font-size: 10px; letter-spacing: .06em; text-transform: uppercase; color: var(--muted);
        }
        td { padding: 10px; border-bottom: 1px solid var(--line); vertical-align: top; }
        .sigs { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 24px; margin-top: 48px; }
        .sig { border-top: 1px solid var(--ink); padding-top: 8px; min-height: 72px; color: var(--muted); font-size: 12px; }
        .foot { margin-top: 28px; color: var(--muted); font-size: 11px; }
        @media print {
            body { padding: 0; }
            .toolbar { display: none !important; }
            .sheet { max-width: none; }
            a { color: inherit; text-decoration: none; }
        }
        @page { margin: 14mm; }
    </style>
</head>
<body>
<div class="sheet">
    @unless ($forPdf ?? false)
        <div class="toolbar">
            @if ($order)
                <a href="{{ route('ops.orders.show', $order) }}">Order</a>
            @endif
            <a href="{{ route('ops.dispatch.challan.pdf', $dispatch) }}">Download</a>
            <button type="button" class="primary" onclick="window.print()">Print</button>
        </div>
    @endunless

    @if (!empty($company['logo']))
        <img src="{{ asset('storage/'.$company['logo']) }}" alt="" style="height:42px;display:block;margin-bottom:8px">
    @endif
    <div class="eyebrow">{{ $company['legal_name'] ?? $company['name'] ?? 'Garrisol' }}</div>
    <h1>Delivery Challan</h1>
    <div class="mono" style="margin-top:6px;font-size:15px;font-weight:600">{{ $dispatch->dispatch_number }}</div>
    <div style="color:#5a635e;margin-top:4px">
        {{ $company['address'] ?? '' }}
        @if (!empty($company['gstin'])) · GSTIN {{ $company['gstin'] }} @endif
        · State {{ $company['state_code'] ?? '33' }}
    </div>

    <table style="width:100%;margin:22px 0 28px;border-collapse:separate;border-spacing:16px 0">
        <tr>
        <td class="box" style="width:55%;vertical-align:top">
            <div class="label">Deliver to</div>
            <div style="font-weight:700;font-size:15px">{{ $customer?->name }}</div>
            <div>{{ $customer?->address }}</div>
            <div>{{ $customer?->city }} @if($customer?->gstin)· GSTIN {{ $customer->gstin }}@endif</div>
            <div style="margin-top:8px">Contact {{ $customer?->contact_name }} · {{ $customer?->phone }}</div>
        </td>
        <td class="box" style="vertical-align:top">
                <div><div class="label">Challan date</div><div class="mono">{{ $dispatch->dispatch_date?->format('d M Y') }}</div></div>
                <div><div class="label">Sales order</div><div class="mono">{{ $order?->so_number }}</div></div>
                <div><div class="label">Vehicle</div><div>{{ $dispatch->vehicle_no ?: '—' }}</div></div>
                <div><div class="label">E-way bill</div><div class="mono">{{ $dispatch->eway_bill_no ?: '—' }}</div></div>
                <div><div class="label">Transporter</div><div>{{ $dispatch->transporter ?: '—' }}</div></div>
                <div><div class="label">Driver</div><div>{{ $dispatch->driver_name ?: '—' }}@if ($dispatch->driver_phone) · {{ $dispatch->driver_phone }}@endif</div></div>
                <div><div class="label">Time</div><div class="mono">{{ $dispatch->dispatched_at?->timezone('Asia/Kolkata')->format('d M Y, H:i') ?: '—' }}</div></div>
        </td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>Batch</th>
                <th>Qty</th>
                <th>UoM</th>
                <th>Invoice</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($dispatch->lines as $i => $line)
                <tr>
                    <td class="mono">{{ $i + 1 }}</td>
                    <td>
                        <div style="font-weight:600">{{ $line->salesOrderLine?->product?->name }}</div>
                        <div style="color:var(--muted)" class="mono">{{ $line->salesOrderLine?->product?->item_code }}</div>
                    </td>
                    <td class="mono">
                        {{ $line->batch?->batch_no }}
                        @if ($line->batch?->expiry_date)
                            <div style="color:var(--muted);font-size:11px">Exp {{ $line->batch->expiry_date->format('d M Y') }}</div>
                        @endif
                    </td>
                    <td class="mono">{{ rtrim(rtrim(number_format((float) $line->qty, 3, '.', ''), '0'), '.') }}</td>
                    <td>{{ $line->salesOrderLine?->uom }}</td>
                    <td class="mono">
                        @if ($line->invoice)
                            @can('invoices.view')
                                <a href="{{ route('ops.invoices.show', $line->invoice) }}">{{ $line->invoice->invoice_number }}</a>
                            @else
                                {{ $line->invoice->invoice_number }}
                            @endcan
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="sigs">
        <div class="sig">Prepared by<br>{{ auth()->user()?->name }}</div>
        <div class="sig">Checked / Warehouse</div>
        <div class="sig">Received by (Customer)</div>
    </div>

    <p class="foot">This is a delivery challan, not a tax invoice. Goods remain subject to invoice terms on {{ $order?->so_number }}.</p>
</div>
</body>
</html>

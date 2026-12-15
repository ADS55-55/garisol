<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tax Invoice {{ $invoice->invoice_number }}</title>
    <style>
        :root {
            --ink: #1a1f1c;
            --muted: #5a635e;
            --line: #c5ccc7;
            --paper: #f7f5f0;
            --green: #1f7a4c;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 28px;
            background: #e8ebe9;
            color: var(--ink);
            font-family: "IBM Plex Sans", "Segoe UI", sans-serif;
            font-size: 12.5px;
            line-height: 1.45;
        }
        .toolbar { max-width: 860px; margin: 0 auto 16px; display: flex; justify-content: flex-end; gap: 8px; }
        .toolbar a, .toolbar button {
            height: 34px; padding: 0 14px; border: 1px solid #b8c0bb; border-radius: 6px;
            background: #fff; color: var(--ink); font: inherit; font-weight: 600; cursor: pointer;
            text-decoration: none; display: inline-flex; align-items: center;
        }
        .toolbar button.primary { background: var(--green); border-color: var(--green); color: #fff; }
        .paper {
            max-width: 860px; margin: 0 auto; background: var(--paper);
            border: 1px solid #d4d9d5; box-shadow: 0 10px 40px rgba(0,0,0,.08);
            padding: 36px 40px 48px;
        }
        .head { display: grid; grid-template-columns: 1.4fr 1fr; gap: 24px; border-bottom: 2px solid var(--ink); padding-bottom: 18px; }
        .brand { font-size: 22px; font-weight: 700; letter-spacing: -.02em; color: var(--green); }
        .doc-title { text-align: right; }
        .doc-title h1 { margin: 0; font-size: 20px; letter-spacing: .04em; text-transform: uppercase; }
        .mono { font-family: "IBM Plex Mono", ui-monospace, monospace; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 20px 0 24px; }
        .box { border: 1px solid var(--line); padding: 12px 14px; background: #fff; }
        .label { color: var(--muted); font-size: 9px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th {
            text-align: left; padding: 8px 8px; border: 1px solid var(--line);
            background: #eef1ef; font-size: 9px; letter-spacing: .06em; text-transform: uppercase; color: var(--muted);
        }
        td { padding: 8px; border: 1px solid var(--line); vertical-align: top; }
        .num { text-align: right; font-family: "IBM Plex Mono", ui-monospace, monospace; }
        .totals { display: grid; grid-template-columns: 1.2fr .8fr; gap: 20px; margin-top: 18px; }
        .words { border: 1px solid var(--line); background: #fff; padding: 12px 14px; font-size: 12px; }
        .sum td { border: 0; padding: 4px 0; }
        .sum tr:last-child td { font-weight: 700; font-size: 14px; padding-top: 8px; border-top: 1px solid var(--ink); }
        .sigs { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 48px; }
        .sig { border-top: 1px solid var(--ink); padding-top: 8px; min-height: 64px; color: var(--muted); }
        .terms { margin-top: 22px; color: var(--muted); font-size: 11px; }
        .badge { display: inline-block; padding: 2px 8px; border: 1px solid var(--line); border-radius: 4px; font-size: 10px; font-weight: 700; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .paper { box-shadow: none; border: 0; max-width: none; padding: 0; background: #fff; }
        }
        @page { margin: 12mm; size: A4; }
    </style>
</head>
<body>
@php
    $gstTotal = (float) $invoice->cgst + (float) $invoice->sgst + (float) $invoice->igst;
@endphp
@unless ($forPdf ?? false)
<div class="toolbar">
    <a href="{{ route('ops.invoices.show', $invoice) }}">← Detail</a>
    <button type="button" class="primary" onclick="window.print()">Print / Save PDF</button>
</div>
@endunless

<div class="paper">
    <div class="head">
        <div>
            @if (!empty($company['logo']))
                <img src="{{ asset('storage/'.$company['logo']) }}" alt="" style="height:42px;display:block;margin-bottom:8px">
            @endif
            <div class="brand">{{ $company['legal_name'] ?? $company['name'] ?? 'Garrisol' }}</div>
            <div style="margin-top:6px;color:var(--muted)">{{ $company['address'] ?? '' }}</div>
            <div style="margin-top:4px">
                @if (!empty($company['gstin'])) GSTIN: <span class="mono">{{ $company['gstin'] }}</span> · @endif
                State: {{ $company['state_code'] ?? '33' }} ({{ $company['state_name'] ?? 'Tamil Nadu' }})
            </div>
        </div>
        <div class="doc-title">
            <h1>{{ $invoice->type === \App\Enums\InvoiceType::CASH ? 'Cash Memo / Tax Invoice' : 'Tax Invoice' }}</h1>
            <div class="mono" style="font-size:15px;font-weight:700;margin-top:8px">{{ $invoice->invoice_number }}</div>
            <div style="margin-top:6px">Date: <span class="mono">{{ $invoice->invoice_date?->format('d/m/Y') }}</span></div>
            <div>Due: <span class="mono">{{ $invoice->due_date?->format('d/m/Y') }}</span></div>
            <div style="margin-top:8px"><span class="badge">{{ $invoice->display_status->value }}</span></div>
        </div>
    </div>

    <div class="meta">
        <div class="box">
            <div class="label">Bill to</div>
            <div style="font-weight:700;font-size:14px">{{ $customer?->name }}</div>
            <div>{{ $customer?->address }}</div>
            <div>{{ $customer?->city }}</div>
            <div style="margin-top:6px">
                @if ($customer?->gstin) GSTIN: <span class="mono">{{ $customer->gstin }}</span><br>@endif
                State code: <span class="mono">{{ $invoice->place_of_supply_state_code }}</span>
            </div>
        </div>
        <div class="box">
            <div class="label">References</div>
            <div>SO: <span class="mono">{{ $invoice->salesOrder?->so_number }}</span></div>
            <div>Challan: <span class="mono">{{ $invoice->dispatch?->dispatch_number }}</span></div>
            <div>Place of supply: <span class="mono">{{ $invoice->place_of_supply_state_code }}</span></div>
            <div style="margin-top:8px;color:var(--muted)">Credit period: {{ $customer?->credit_period_days }} days</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Description</th>
                <th>HSN</th>
                <th class="num">Qty</th>
                <th>UoM</th>
                <th class="num">Rate</th>
                <th class="num">Taxable</th>
                <th class="num">GST%</th>
                <th class="num">CGST</th>
                <th class="num">SGST</th>
                <th class="num">IGST</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->lines as $i => $line)
                <tr>
                    <td class="mono">{{ $i + 1 }}</td>
                    <td>
                        <strong>{{ $line->product?->name }}</strong>
                        <div style="color:var(--muted)" class="mono">{{ $line->product?->item_code }}</div>
                    </td>
                    <td class="mono">{{ $line->hsn_code }}</td>
                    <td class="num">{{ rtrim(rtrim(number_format((float)$line->qty, 3, '.', ''), '0'), '.') }}</td>
                    <td>{{ $line->uom }}</td>
                    <td class="num">{{ number_format((float)$line->rate, 2) }}</td>
                    <td class="num">{{ number_format((float)$line->taxable, 2) }}</td>
                    <td class="num">{{ number_format((float)$line->gst_rate_pct, 2) }}</td>
                    <td class="num">{{ number_format((float)$line->cgst, 2) }}</td>
                    <td class="num">{{ number_format((float)$line->sgst, 2) }}</td>
                    <td class="num">{{ number_format((float)$line->igst, 2) }}</td>
                    <td class="num">{{ number_format((float)$line->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="words">
            <div class="label">Amount in words</div>
            {{ $invoice->amount_in_words }}
        </div>
        <table class="sum">
            <tr><td>Taxable value</td><td class="num">₹ {{ number_format((float)$invoice->total_taxable, 2) }}</td></tr>
            <tr><td>CGST</td><td class="num">₹ {{ number_format((float)$invoice->cgst, 2) }}</td></tr>
            <tr><td>SGST</td><td class="num">₹ {{ number_format((float)$invoice->sgst, 2) }}</td></tr>
            <tr><td>IGST</td><td class="num">₹ {{ number_format((float)$invoice->igst, 2) }}</td></tr>
            <tr><td>Total GST</td><td class="num">₹ {{ number_format($gstTotal, 2) }}</td></tr>
            <tr><td>Grand total</td><td class="num">₹ {{ number_format((float)$invoice->grand_total, 2) }}</td></tr>
        </table>
    </div>

    <div class="terms">
        <strong>Terms:</strong> Payment due within credit period. Interest may apply on overdue balances.
        Goods once sold are not returnable except under approved credit note. This is a computer-generated tax invoice.
    </div>

    <div class="sigs">
        <div class="sig">Customer acknowledgement</div>
        <div class="sig">For {{ $company['legal_name'] ?? $company['name'] ?? 'Garrisol' }}<br>Authorised signatory</div>
    </div>
</div>
</body>
</html>

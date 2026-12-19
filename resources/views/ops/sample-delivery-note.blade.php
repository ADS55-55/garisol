<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Delivery note {{ $sample->delivery_note_no }}</title>
    <style>
        body { margin: 0; padding: 32px; color: #1a1f1c; font-family: "Segoe UI", sans-serif; font-size: 13px; background: #fff; }
        .sheet { max-width: 820px; margin: 0 auto; }
        .toolbar { display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 20px; }
        .toolbar a, .toolbar button { height: 34px; padding: 0 14px; border: 1px solid #c9d0cb; border-radius: 6px; background: #fff; color: #1a1f1c; font: inherit; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; }
        .toolbar button.primary { background: #1f7a4c; border-color: #1f7a4c; color: #fff; }
        h1 { margin: 0; font-size: 22px; }
        .eyebrow { color: #1f7a4c; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; }
        th { text-align: left; padding: 8px 10px; border-bottom: 2px solid #1a1f1c; font-size: 10px; letter-spacing: .06em; text-transform: uppercase; color: #5a635e; }
        td { padding: 10px; border-bottom: 1px solid #c9d0cb; }
        .sigs { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 24px; margin-top: 48px; }
        .sig { border-top: 1px solid #1a1f1c; padding-top: 8px; min-height: 72px; color: #5a635e; font-size: 12px; }
        .foot { margin-top: 28px; color: #5a635e; font-size: 11px; }
        @media print { .toolbar { display: none !important; } body { padding: 0; } }
    </style>
</head>
<body>
<div class="sheet">
    @unless ($forPdf ?? false)
        <div class="toolbar">
            <a href="{{ route('ops.dispatch') }}">Dispatch queue</a>
            <a href="{{ route('ops.sample-note.pdf', $sample) }}">Download</a>
            <button type="button" class="primary" onclick="window.print()">Print</button>
        </div>
    @endunless
    <div class="eyebrow">{{ $company['legal_name'] ?? $company['name'] ?? 'Garrisol' }}</div>
    <h1>Delivery note</h1>
    <div style="margin-top:6px;font-weight:650">{{ $sample->delivery_note_no }}</div>
    <div style="color:#5a635e;margin-top:4px">Sample {{ $sample->sample_no }} · {{ $sample->dispatched_at?->timezone('Asia/Kolkata')->format('d M Y') }}</div>

    <table>
        <tr>
            <th>To</th>
            <th>Material</th>
            <th>Batch</th>
            <th>Pack</th>
            <th>Qty</th>
        </tr>
        <tr>
            <td>
                <strong>{{ $sample->customer_name }}</strong>
                <div style="color:#5a635e">{{ $sample->customer_id ? 'Customer' : 'Lead' }}</div>
            </td>
            <td>{{ $sample->product_name }}</td>
            <td>{{ $sample->batch?->batch_no ?? '—' }}</td>
            <td>{{ $sample->pack_description ?: '—' }}</td>
            <td>{{ rtrim(rtrim(number_format((float) $sample->qty, 3, '.', ''), '0'), '.') }} {{ $sample->unit }}</td>
        </tr>
    </table>

    <div class="sigs">
        <div class="sig">Prepared by</div>
        <div class="sig">Checked by</div>
        <div class="sig">Received by</div>
    </div>
    <p class="foot">This delivery note is for a sample. It is not a tax invoice.</p>
</div>
</body>
</html>

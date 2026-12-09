<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\CustomerUpload;
use App\Models\Product;
use App\Services\AuditService;
use App\Services\InvoiceService;
use App\Services\ReceivablesService;
use App\Services\Reports\PeriodRange;
use App\Services\Settings;
use App\Support\BuyerScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BuyerFileController extends Controller
{
    public function invoice(int $invoice, InvoiceService $invoices, AuditService $audit)
    {
        $row = BuyerScope::invoice($invoice)->load(['customer', 'salesOrder', 'dispatch', 'lines.product', 'lines.batch']);
        $audit->logModel('buyer.invoice_pdf', $row);
        $view = view('ops.tax-invoice-print', [
            'invoice' => $row,
            'customer' => $row->customer,
            'company' => $invoices->companyProfile(),
            'paid' => $row->paidAmount(),
            'balance' => $row->balance,
        ]);
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return $view;
        }
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($view->render())->setPaper('a4');

        return $pdf->download($row->invoice_number.'.pdf');
    }

    public function ledger(Request $request, string $format, ReceivablesService $receivables, Settings $settings, AuditService $audit)
    {
        $customer = BuyerScope::customer();
        [$from, $to, $label] = PeriodRange::resolve($request->string('period', 'this_month'), $request->string('from'), $request->string('to'));
        $ledger = collect($receivables->customerLedger($customer));
        $opening = (float) ($ledger->filter(fn ($row) => ($row['date'] ?? '') < $from)->last()['balance'] ?? 0);
        $rows = $ledger->filter(fn ($row) => ($row['date'] ?? '') >= $from && ($row['date'] ?? '') <= $to)->values();
        $closing = $rows->isEmpty() ? $opening : (float) $rows->last()['balance'];
        $audit->log('buyer.ledger_'.$format, 'Customer', $customer->id, null, ['from' => $from, 'to' => $to], null, null, 'Buyer');

        if ($format === 'excel') {
            $csv = fopen('php://temp', 'r+');
            fwrite($csv, "\xEF\xBB\xBF");
            fputcsv($csv, ['Date', 'Type', 'Reference', 'Debit', 'Credit', 'Balance']);
            fputcsv($csv, [$from, 'Opening', '', '', '', $opening]);
            foreach ($rows as $row) {
                fputcsv($csv, [$row['date'], $row['type'], $row['ref'], $row['debit'], $row['credit'], $row['balance']]);
            }
            fputcsv($csv, [$to, 'Closing', '', '', '', $closing]);
            rewind($csv);

            return response(stream_get_contents($csv), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="ledger-'.$customer->customer_code.'.csv"',
            ]);
        }

        $html = view('buyer.ledger-pdf', [
            'customer' => $customer,
            'company' => $settings->company(),
            'rows' => $rows,
            'opening' => $opening,
            'closing' => $closing,
            'label' => $label,
        ])->render();
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return response($html, 200, ['Content-Type' => 'text/html']);
        }

        return \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4')->download('ledger-'.$customer->customer_code.'.pdf');
    }

    public function product(Product $product, string $kind, AuditService $audit)
    {
        BuyerScope::customer();
        $audit->logModel('buyer.document_download', $product, null, ['kind' => $kind]);
        if ($kind === 'msds') {
            $media = $product->getFirstMedia('msds');
            abort_unless($media, 404);

            return response()->download($media->getPath(), $media->file_name);
        }
        $sheet = $product->getFirstMedia('spec_sheet');
        if ($sheet) {
            return response()->download($sheet->getPath(), $sheet->file_name);
        }
        $doc = $product->documents()->where('label', 'like', '%spec%')->first();
        abort_unless($doc, 404);

        return Storage::disk('local')->download($doc->path, $doc->original_name ?: 'spec.pdf');
    }

    public function upload(CustomerUpload $upload, AuditService $audit)
    {
        abort_unless((int) $upload->customer_id === (int) BuyerScope::customer()->id, 404);
        $audit->logModel('buyer.document_download', $upload);

        return Storage::disk('local')->download($upload->path, $upload->original_name ?: 'document');
    }
}

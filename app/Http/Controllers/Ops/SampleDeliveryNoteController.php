<?php

namespace App\Http\Controllers\Ops;

use App\Models\Sample;
use App\Services\InvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SampleDeliveryNoteController
{
    public function __invoke(Sample $sample, InvoiceService $invoices): View
    {
        abort_unless(auth()->user()?->can('dispatch.view'), 403);
        abort_unless($sample->delivery_note_no, 404);

        $sample->load(['product', 'batch', 'customer', 'lead']);

        return view('ops.sample-delivery-note', [
            'sample' => $sample,
            'company' => $invoices->companyProfile(),
        ]);
    }

    public function pdf(Sample $sample, InvoiceService $invoices): Response
    {
        abort_unless(auth()->user()?->can('dispatch.view'), 403);
        abort_unless($sample->delivery_note_no, 404);
        $sample->load(['product', 'batch', 'customer', 'lead']);

        $html = view('ops.sample-delivery-note', [
            'sample' => $sample,
            'company' => $invoices->companyProfile(),
            'forPdf' => true,
        ])->render();

        $name = str_replace(['/', '\\'], '-', $sample->delivery_note_no);

        return Pdf::loadHTML($html)->setPaper('a4')->download($name.'.pdf');
    }
}

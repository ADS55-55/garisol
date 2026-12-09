<?php

namespace App\Livewire\Ops;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Invoice')]
class InvoiceDetailPage extends Component
{
    use AuthorizesRequests;

    public string $workspace = 'OPS';

    public Invoice $invoice;

    public function mount(Invoice $invoice): void
    {
        $this->authorize('view', $invoice);
        $this->invoice = $invoice->load([
            'customer',
            'salesOrder',
            'dispatch',
            'lines.product',
            'allocations.receipt',
        ]);
    }

    public string $emailNote = '';

    public function emailCustomer(): void
    {
        $this->authorize('view', $this->invoice);
        $this->invoice->loadMissing(['customer', 'salesOrder', 'dispatch', 'lines.product']);
        $to = $this->invoice->customer?->email;
        if (! $to) {
            $this->emailNote = 'This customer has no email address.';

            return;
        }
        $html = view('ops.tax-invoice-print', [
            'invoice' => $this->invoice,
            'customer' => $this->invoice->customer,
            'company' => app(\App\Services\InvoiceService::class)->companyProfile(),
            'paid' => $this->invoice->paidAmount(),
            'balance' => $this->invoice->balance,
        ])->render();
        $pdf = class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)
            ? \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->output()
            : $html;
        $name = $this->invoice->invoice_number.'.pdf';
        \Illuminate\Support\Facades\Mail::raw(
            'Invoice '.$this->invoice->invoice_number.' is attached.',
            function ($message) use ($to, $pdf, $name) {
                $message->to($to)
                    ->subject('Invoice '.$this->invoice->invoice_number)
                    ->attachData($pdf, $name, ['mime' => 'application/pdf']);
            }
        );
        app(\App\Services\AuditService::class)->log(
            'invoice_email',
            'Invoice',
            $this->invoice->id,
            null,
            ['to' => $to],
            module: 'Operations',
            entityLabel: $this->invoice->invoice_number,
        );
        $this->emailNote = 'Emailed to '.$to.'.';
    }

    public function render(InvoiceService $invoices)
    {
        return view('livewire.ops.invoice-detail-page', [
            'company' => $invoices->companyProfile(),
            'paid' => $this->invoice->paidAmount(),
            'balance' => $this->invoice->balance,
            'progress' => $this->invoice->paymentProgressPct(),
            'displayStatus' => $this->invoice->display_status,
            'canCancelHint' => $this->invoice->status !== InvoiceStatus::CANCELLED,
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => $this->invoice->invoice_number,
        ]);
    }
}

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

<?php

namespace App\Livewire\Buyer;

use App\Services\CreditService;
use App\Services\ReceivablesService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.buyer')]
#[Title('Outstanding')]
class BuyerOutstandingPage extends Component
{
    public function render(CreditService $credit, ReceivablesService $receivables)
    {
        $buyer = Auth::guard('buyer')->user();
        $customer = $buyer->customer();
        $snapshot = $credit->outstanding($customer);
        $ledger = collect($receivables->customerLedger($customer))->take(40)->values();

        $openInvoices = $customer->invoices()
            ->whereIn('status', [
                \App\Enums\InvoiceStatus::UNPAID,
                \App\Enums\InvoiceStatus::PARTIAL,
                \App\Enums\InvoiceStatus::OVERDUE,
            ])
            ->latest('due_date')
            ->limit(20)
            ->get();

        return view('livewire.buyer.outstanding-page', [
            'snapshot' => $snapshot,
            'openInvoices' => $openInvoices,
            'ledger' => $ledger,
        ])->layoutData(['title' => 'Outstanding']);
    }
}

<?php

namespace App\Livewire\Buyer;

use App\Enums\InvoiceStatus;
use App\Support\BuyerScope;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.buyer')]
#[Title('Invoices')]
class BuyerInvoicesPage extends Component
{
    #[Url]
    public string $tab = 'all';

    public function render()
    {
        $customer = BuyerScope::customer();
        $query = $customer->invoices()->where('status', '!=', InvoiceStatus::CANCELLED)->latest('invoice_date');
        $all = (clone $query)->get();
        $rows = $all->filter(function ($invoice) {
            return match ($this->tab) {
                'unpaid' => in_array($invoice->status, [InvoiceStatus::UNPAID, InvoiceStatus::PARTIAL, InvoiceStatus::OVERDUE], true),
                'overdue' => $invoice->is_overdue || $invoice->status === InvoiceStatus::OVERDUE,
                'paid' => $invoice->status === InvoiceStatus::PAID,
                default => true,
            };
        })->values();

        return view('livewire.buyer.invoices-page', [
            'rows' => $rows,
            'counts' => [
                'all' => $all->count(),
                'unpaid' => $all->whereIn('status', [InvoiceStatus::UNPAID, InvoiceStatus::PARTIAL, InvoiceStatus::OVERDUE])->count(),
                'overdue' => $all->filter(fn ($invoice) => $invoice->is_overdue || $invoice->status === InvoiceStatus::OVERDUE)->count(),
                'paid' => $all->where('status', InvoiceStatus::PAID)->count(),
            ],
        ])->layoutData(['title' => 'Invoices']);
    }
}

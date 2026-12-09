<?php

namespace App\Livewire\Command;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMode;
use App\Models\Invoice;
use App\Models\PaymentReceipt;
use App\Services\ReceivablesService;
use App\Support\Navigation;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.garrisol')]
#[Title('Collections & Receivables')]
class CollectionsPage extends Component
{
    public string $workspace = 'COMMAND';

    public function mount(): void
    {
        abort_if(Navigation::isPortalUser(auth()->user()), 403);
    }

    public function render(ReceivablesService $receivables)
    {
        $summary = $receivables->summary();
        $byCustomer = $receivables->ageing('customer')->sortByDesc('total')->take(6)->values();
        $byPerson = $receivables->ageing('salesperson')->sortByDesc('total')->take(6)->values();

        $overdue = Invoice::query()
            ->with(['customer.owner'])
            ->whereNotIn('status', [InvoiceStatus::PAID, InvoiceStatus::CANCELLED])
            ->whereDate('due_date', '<', now()->toDateString())
            ->orderBy('due_date')
            ->limit(12)
            ->get()
            ->map(function (Invoice $invoice) {
                return [
                    'customer' => $invoice->customer?->name ?? '—',
                    'customer_id' => $invoice->customer_id,
                    'owner' => $invoice->customer?->owner?->name ?? '—',
                    'number' => $invoice->invoice_number,
                    'invoice_id' => $invoice->id,
                    'days' => $invoice->due_date ? (int) $invoice->due_date->startOfDay()->diffInDays(now()->startOfDay()) : 0,
                    'balance' => $invoice->balance,
                    'bounces' => (int) ($invoice->customer?->bounced_count ?? 0),
                ];
            })
            ->filter(fn ($row) => $row['balance'] > 0.0001)
            ->sortByDesc('days')
            ->values();

        $pdcs = PaymentReceipt::query()
            ->with('customer')
            ->where('mode', PaymentMode::PDC)
            ->whereBetween('cheque_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->orderBy('cheque_date')
            ->get();

        return view('livewire.command.collections-page', [
            'summary' => $summary,
            'byCustomer' => $byCustomer,
            'byPerson' => $byPerson,
            'overdue' => $overdue,
            'pdcs' => $pdcs,
            'overdue60' => round((float) $byCustomer->sum('b60'), 2),
        ])->layoutData(['workspace' => $this->workspace, 'title' => 'Collections & Receivables']);
    }
}

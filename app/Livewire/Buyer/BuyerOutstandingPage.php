<?php

namespace App\Livewire\Buyer;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentReceiptStatus;
use App\Models\PaymentReceipt;
use App\Services\CreditService;
use App\Services\ReceivablesService;
use App\Services\Settings;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.buyer')]
#[Title('Outstanding')]
class BuyerOutstandingPage extends Component
{
    public function render(CreditService $credit, ReceivablesService $receivables, Settings $settings)
    {
        $buyer = Auth::guard('buyer')->user();
        $customer = $buyer->customer();
        $snapshot = $credit->outstanding($customer);
        $ledger = collect($receivables->customerLedger($customer))->take(40)->values();

        $openInvoices = $customer->invoices()
            ->whereIn('status', [
                InvoiceStatus::UNPAID,
                InvoiceStatus::PARTIAL,
                InvoiceStatus::OVERDUE,
            ])
            ->latest('due_date')
            ->limit(20)
            ->get();

        $payments = PaymentReceipt::query()
            ->with('allocations.invoice')
            ->where('customer_id', $customer->id)
            ->where('status', PaymentReceiptStatus::CLEARED)
            ->latest('receipt_date')
            ->limit(30)
            ->get();

        return view('livewire.buyer.outstanding-page', [
            'snapshot' => $snapshot,
            'openInvoices' => $openInvoices,
            'ledger' => $ledger,
            'payments' => $payments,
            'buckets' => $this->buckets($openInvoices, $settings->customers()['ageing_buckets']),
        ])->layoutData(['title' => 'Outstanding']);
    }

    private function buckets($invoices, string $spec): array
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $spec))));
        $buckets = array_map(fn ($label) => ['label' => $label, 'total' => 0.0], $parts);
        foreach ($invoices as $invoice) {
            $days = $invoice->due_date ? max(0, (int) $invoice->due_date->diffInDays(now(), false)) : 0;
            foreach ($parts as $index => $part) {
                if (str_contains($part, '+')) {
                    if ($days >= (int) $part) {
                        $buckets[$index]['total'] += (float) $invoice->balance;
                        break;
                    }
                } elseif (str_contains($part, '-')) {
                    [$from, $to] = array_map('intval', explode('-', $part, 2));
                    if ($days >= $from && $days <= $to) {
                        $buckets[$index]['total'] += (float) $invoice->balance;
                        break;
                    }
                }
            }
        }

        return $buckets;
    }
}

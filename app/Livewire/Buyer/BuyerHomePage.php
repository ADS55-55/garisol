<?php

namespace App\Livewire\Buyer;

use App\Enums\PaymentReceiptStatus;
use App\Enums\SalesOrderStatus;
use App\Services\CreditService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.buyer')]
#[Title('Buyer home')]
class BuyerHomePage extends Component
{
    public function render(CreditService $credit)
    {
        $buyer = Auth::guard('buyer')->user();
        $buyer->loadMissing('paymentTerm');
        $customer = $buyer->customer();
        $snapshot = $credit->outstanding($customer);

        $openOrders = $customer->salesOrders()
            ->whereNotIn('status', [
                SalesOrderStatus::CANCELLED,
                SalesOrderStatus::CLOSED,
                SalesOrderStatus::INVOICED,
            ])
            ->count();

        $pendingApproval = $customer->salesOrders()
            ->where('status', SalesOrderStatus::PENDING_APPROVAL)
            ->count();

        $recentOrders = $customer->salesOrders()
            ->latest('order_date')
            ->limit(10)
            ->get();

        $months = collect(range(5, 0))->map(fn (int $i) => now()->startOfMonth()->subMonths($i));
        $trendLabels = $months->map(fn (Carbon $m) => $m->format('M'))->all();
        $booked = $months->map(function (Carbon $month) use ($customer) {
            return round((float) $customer->salesOrders()
                ->where('status', '!=', SalesOrderStatus::CANCELLED)
                ->whereDate('order_date', '>=', $month->toDateString())
                ->whereDate('order_date', '<=', $month->copy()->endOfMonth()->toDateString())
                ->sum('grand_total'), 2);
        })->all();
        $collected = $months->map(function (Carbon $month) use ($customer) {
            return round((float) $customer->paymentReceipts()
                ->where('status', PaymentReceiptStatus::CLEARED)
                ->whereDate('receipt_date', '>=', $month->toDateString())
                ->whereDate('receipt_date', '<=', $month->copy()->endOfMonth()->toDateString())
                ->sum('amount'), 2);
        })->all();

        $booked6m = round(array_sum($booked), 2);
        $collected6m = round(array_sum($collected), 2);
        $limit = max(0.01, (float) ($snapshot['credit_limit'] ?? 0));
        $used = max(0, (float) ($snapshot['outstanding'] ?? 0));
        $available = max(0, (float) ($snapshot['available_credit'] ?? 0));
        $utilPct = round(min(100, ($used / $limit) * 100), 1);

        $openInvoices = $customer->invoices()
            ->whereIn('status', [
                \App\Enums\InvoiceStatus::UNPAID,
                \App\Enums\InvoiceStatus::PARTIAL,
                \App\Enums\InvoiceStatus::OVERDUE,
            ])
            ->latest('due_date')
            ->limit(5)
            ->get();

        return view('livewire.buyer.home-page', [
            'buyer' => $buyer,
            'snapshot' => $snapshot,
            'openOrders' => $openOrders,
            'pendingApproval' => $pendingApproval,
            'recentOrders' => $recentOrders,
            'openInvoices' => $openInvoices,
            'trendLabels' => $trendLabels,
            'booked' => $booked,
            'collected' => $collected,
            'booked6m' => $booked6m,
            'collected6m' => $collected6m,
            'utilPct' => $utilPct,
            'creditUtil' => [
                'used' => $used,
                'available' => $available,
            ],
        ])->layoutData(['title' => 'Home']);
    }
}

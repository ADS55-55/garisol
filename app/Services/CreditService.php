<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentReceiptStatus;
use App\Enums\SalesOrderStatus;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\SalesOrder;
use Illuminate\Support\Facades\DB;

class CreditService
{
    /**
     * Open invoice balances + approved-not-yet-invoiced order totals.
     *
     * @return array{
     *   outstanding: float,
     *   invoice_outstanding: float,
     *   open_order_total: float,
     *   credit_limit: float,
     *   available_credit: float,
     *   overdue_days: int
     * }
     */
    public function outstanding(Customer $customer): array
    {
        $invoiceOutstanding = (float) Invoice::query()
            ->where('customer_id', $customer->id)
            ->whereIn('status', [
                InvoiceStatus::UNPAID,
                InvoiceStatus::PARTIAL,
                InvoiceStatus::OVERDUE,
            ])
            ->get()
            ->sum(function (Invoice $invoice) {
                $paid = (float) $invoice->allocations()
                    ->whereHas('receipt', fn ($q) => $q->where('status', PaymentReceiptStatus::CLEARED))
                    ->sum('amount');
                $notes = $invoice->approvedNoteNet();

                return max(0, (float) $invoice->grand_total - $paid - $notes);
            });

        $openOrderTotal = (float) SalesOrder::query()
            ->where('customer_id', $customer->id)
            ->whereIn('status', [
                SalesOrderStatus::APPROVED,
                SalesOrderStatus::PARTIALLY_DISPATCHED,
                SalesOrderStatus::DISPATCHED,
            ])
            ->sum('grand_total');

        $outstanding = $invoiceOutstanding + $openOrderTotal;
        $limit = (float) $customer->credit_limit;

        $oldestDue = Invoice::query()
            ->where('customer_id', $customer->id)
            ->whereIn('status', [InvoiceStatus::UNPAID, InvoiceStatus::PARTIAL, InvoiceStatus::OVERDUE])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString())
            ->orderBy('due_date')
            ->value('due_date');

        $overdueDays = $oldestDue
            ? (int) now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($oldestDue)->startOfDay(), false) * -1
            : 0;
        if ($oldestDue) {
            $overdueDays = (int) \Illuminate\Support\Carbon::parse($oldestDue)->startOfDay()->diffInDays(now()->startOfDay());
        }

        return [
            'outstanding' => round($outstanding, 2),
            'invoice_outstanding' => round($invoiceOutstanding, 2),
            'open_order_total' => round($openOrderTotal, 2),
            'credit_limit' => $limit,
            'available_credit' => round($limit - $outstanding, 2),
            'overdue_days' => max(0, $overdueDays),
        ];
    }

    public function availableCredit(Customer $customer): float
    {
        return $this->outstanding($customer)['available_credit'];
    }
}

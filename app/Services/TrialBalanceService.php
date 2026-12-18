<?php

namespace App\Services;

use App\Enums\InvoiceType;
use App\Enums\NoteType;
use App\Enums\PaymentReceiptStatus;
use App\Models\CreditDebitNote;
use App\Models\Customer;
use App\Models\ExpenseHead;
use App\Models\Grn;
use App\Models\Invoice;
use App\Models\PaymentAllocation;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Support\Carbon;

class TrialBalanceService
{
    /**
     * Standard trial balance. Personal accounts are summarised.
     * Credit sales and cash sales sit on the credit side.
     *
     * @return array{
     *     groups:list<array{title:string,rows:list<array{particular:string,debit:float,credit:float}>}>,
     *     debit:float,
     *     credit:float
     * }
     */
    public function asOn(string $asOn): array
    {
        $asOn = Carbon::parse($asOn)->toDateString();

        $debtorNet = [];
        $creditSales = 0.0;
        $cashSales = 0.0;

        foreach (Invoice::query()->whereDate('invoice_date', '<=', $asOn)->get(['customer_id', 'grand_total', 'type']) as $invoice) {
            $amount = (float) $invoice->grand_total;
            $debtorNet[$invoice->customer_id] = ($debtorNet[$invoice->customer_id] ?? 0) + $amount;
            if ($invoice->type === InvoiceType::CASH) {
                $cashSales += $amount;
            } else {
                $creditSales += $amount;
            }
        }

        $receipts = PaymentAllocation::query()
            ->selectRaw('payment_receipts.customer_id as customer_id, SUM(payment_allocations.amount) as total')
            ->join('payment_receipts', 'payment_receipts.id', '=', 'payment_allocations.receipt_id')
            ->whereNotNull('payment_allocations.invoice_id')
            ->where('payment_receipts.status', PaymentReceiptStatus::CLEARED->value)
            ->whereNull('payment_receipts.deleted_at')
            ->whereDate('payment_receipts.receipt_date', '<=', $asOn)
            ->groupBy('payment_receipts.customer_id')
            ->pluck('total', 'customer_id');

        $bankDebit = 0.0;
        foreach ($receipts as $customerId => $total) {
            $amount = (float) $total;
            $debtorNet[$customerId] = ($debtorNet[$customerId] ?? 0) - $amount;
            $bankDebit += $amount;
        }

        $notes = CreditDebitNote::query()
            ->with('invoice:id,type')
            ->where('status', 'APPROVED')
            ->whereDate('updated_at', '<=', $asOn)
            ->get(['customer_id', 'invoice_id', 'type', 'amount', 'gst_amount']);

        foreach ($notes as $note) {
            $amount = (float) $note->amount + (float) $note->gst_amount;
            $sign = $note->type === NoteType::CREDIT ? -1 : 1;
            $debtorNet[$note->customer_id] = ($debtorNet[$note->customer_id] ?? 0) + ($sign * $amount);
            if ($note->invoice?->type === InvoiceType::CASH) {
                $cashSales += $sign * $amount;
            } else {
                $creditSales += $sign * $amount;
            }
        }

        $creditorNet = [];
        $purchases = 0.0;
        foreach (Grn::query()->with('lines')->where('status', 'POSTED')->get() as $grn) {
            $date = $grn->supplier_invoice_date?->toDateString() ?? $grn->created_at?->toDateString();
            if ($date && $date > $asOn) {
                continue;
            }
            $value = round($grn->lines->sum(fn ($line) => (float) $line->qty_accepted * (float) $line->rate), 2);
            $creditorNet[$grn->supplier_id] = ($creditorNet[$grn->supplier_id] ?? 0) + $value;
            $purchases += $value;
        }

        $expenses = [];
        $bankCredit = 0.0;
        foreach (SupplierPayment::query()->whereDate('payment_date', '<=', $asOn)->get(['supplier_id', 'kind', 'amount', 'expense_head_id']) as $payment) {
            $amount = (float) $payment->amount;
            $bankCredit += $amount;
            if ($payment->kind === 'sundry') {
                $headId = (int) ($payment->expense_head_id ?? 0);
                $expenses[$headId] = ($expenses[$headId] ?? 0) + $amount;
            } else {
                $creditorNet[$payment->supplier_id] = ($creditorNet[$payment->supplier_id] ?? 0) - $amount;
            }
        }

        $customers = Customer::query()->whereIn('id', array_keys($debtorNet))->get(['id', 'name'])->keyBy('id');
        $suppliers = Supplier::query()->whereIn('id', array_filter(array_keys($creditorNet)))->get(['id', 'name'])->keyBy('id');

        $capital = app(Settings::class)->openingCapital($asOn);
        $bank = round($bankDebit - $bankCredit + $capital, 2);

        $assets = [];
        if ($bank >= 0) {
            $this->push($assets, 'Bank', $bank);
        }
        $debtorRows = [];
        $creditCustomers = [];
        foreach ($debtorNet as $id => $balance) {
            $balance = round($balance, 2);
            $name = $customers->get($id)?->name ?? 'Customer';
            if ($balance > 0.009) {
                $debtorRows[] = ['name' => $name, 'balance' => $balance];
            } elseif ($balance < -0.009) {
                $creditCustomers[] = ['name' => $name, 'balance' => $balance];
            }
        }
        usort($debtorRows, fn (array $a, array $b) => strcasecmp($a['name'], $b['name']));
        foreach ($debtorRows as $row) {
            $this->push($assets, $row['name'], $row['balance']);
        }

        $expenseRows = [];
        $this->push($expenseRows, 'Purchases', $purchases);
        $heads = ExpenseHead::query()->whereIn('id', array_filter(array_keys($expenses)))->pluck('name', 'id');
        $namedExpenses = [];
        foreach ($expenses as $id => $amount) {
            $namedExpenses[] = ['name' => $heads[$id] ?? 'Sundry expenses', 'amount' => round((float) $amount, 2)];
        }
        usort($namedExpenses, fn (array $a, array $b) => strcasecmp($a['name'], $b['name']));
        foreach ($namedExpenses as $expense) {
            $this->push($expenseRows, $expense['name'], $expense['amount']);
        }
        foreach ($creditorNet as $id => $balance) {
            $balance = round((float) $balance, 2);
            if ($balance < -0.009) {
                $this->push($assets, 'Advance — '.($suppliers->get($id)?->name ?? 'Supplier'), abs($balance));
            }
        }

        $liabilities = [];
        if ($capital > 0) {
            $this->push($liabilities, 'Capital', -$capital);
        }
        if ($bank < 0) {
            $this->push($liabilities, 'Bank overdraft', $bank);
        }
        $creditorRows = [];
        foreach ($creditorNet as $id => $balance) {
            $balance = round((float) $balance, 2);
            if ($balance > 0.009) {
                $creditorRows[] = ['name' => $suppliers->get($id)?->name ?? 'Supplier', 'balance' => -$balance];
            }
        }
        usort($creditorRows, fn (array $a, array $b) => strcasecmp($a['name'], $b['name']));
        foreach ($creditorRows as $row) {
            $this->push($liabilities, $row['name'], $row['balance']);
        }
        usort($creditCustomers, fn (array $a, array $b) => strcasecmp($a['name'], $b['name']));
        foreach ($creditCustomers as $row) {
            $this->push($liabilities, $row['name'], $row['balance']);
        }

        $income = [];
        $this->push($income, 'Credit sales', -$creditSales);
        $this->push($income, 'Cash sales', -$cashSales);

        $groups = array_values(array_filter([
            ['title' => 'Assets', 'rows' => $assets],
            ['title' => 'Expenses', 'rows' => $expenseRows],
            ['title' => 'Liabilities', 'rows' => $liabilities],
            ['title' => 'Income', 'rows' => $income],
        ], fn (array $group) => $group['rows'] !== []));

        $rows = $groups === [] ? [] : array_merge(...array_column($groups, 'rows'));

        return [
            'groups' => $groups,
            'debit' => round(array_sum(array_column($rows, 'debit')), 2),
            'credit' => round(array_sum(array_column($rows, 'credit')), 2),
        ];
    }

    /**
     * @param  list<array{particular:string,debit:float,credit:float}>  $lines
     */
    private function push(array &$lines, string $particular, float $signed): void
    {
        $signed = round($signed, 2);
        if (abs($signed) < 0.01) {
            return;
        }
        $lines[] = [
            'particular' => $particular,
            'debit' => $signed > 0 ? $signed : 0.0,
            'credit' => $signed < 0 ? abs($signed) : 0.0,
        ];
    }

}

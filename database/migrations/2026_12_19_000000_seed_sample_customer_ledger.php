<?php

use App\Enums\CustomerStatus;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\NoteStatus;
use App\Enums\NoteType;
use App\Enums\PaymentMode;
use App\Enums\PaymentReceiptStatus;
use App\Enums\SalesOrderStatus;
use App\Models\CreditDebitNote;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\PaymentAllocation;
use App\Models\PaymentReceipt;
use App\Models\PaymentTerm;
use App\Models\SalesOrder;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (Customer::query()->where('customer_code', 'SAMPLE-LEDGER')->exists()) {
            return;
        }

        $user = User::query()->orderBy('id')->first();
        $term = PaymentTerm::query()->orderBy('id')->first();
        if (! $user || ! $term) {
            return;
        }

        DB::transaction(function () use ($user, $term) {
            $customer = Customer::withoutEvents(fn () => Customer::create([
                'customer_code' => 'SAMPLE-LEDGER',
                'name' => 'Mehta Mills (sample)',
                'address' => '14 Mill Road, Tiruppur',
                'city' => 'Tiruppur',
                'state_code' => '33',
                'contact_name' => 'R. Mehta',
                'phone' => '9840011122',
                'email' => 'mehta.sample@example.in',
                'payment_term_id' => $term->id,
                'credit_limit' => 200000,
                'credit_period_days' => 30,
                'owner_id' => $user->id,
                'status' => CustomerStatus::ACTIVE,
                'in_main_book' => true,
            ]));

            $order = SalesOrder::withoutEvents(fn () => SalesOrder::create([
                'so_number' => 'SAMPLE-SO-LEDGER',
                'customer_id' => $customer->id,
                'owner_id' => $user->id,
                'status' => SalesOrderStatus::INVOICED,
                'order_date' => now()->subDays(20)->toDateString(),
                'total_taxable' => 53390.00,
                'total_gst' => 9610.00,
                'grand_total' => 63000.00,
            ]));

            $first = $this->invoice($order, $customer, 'SAMPLE/INV/01', 40678.00, 7312.00, 48000.00, now()->subDays(18), InvoiceStatus::PARTIAL);
            $second = $this->invoice($order, $customer, 'SAMPLE/INV/02', 12712.00, 2288.00, 15000.00, now()->subDays(6), InvoiceStatus::UNPAID);

            $receipt = PaymentReceipt::withoutEvents(fn () => PaymentReceipt::create([
                'receipt_number' => 'SAMPLE/RCT/01',
                'customer_id' => $customer->id,
                'receipt_date' => now()->subDays(12)->toDateString(),
                'amount' => 20000,
                'mode' => PaymentMode::NEFT,
                'reference_no' => 'UTR-SAMPLE-20481',
                'bank_name' => 'HDFC Bank',
                'status' => PaymentReceiptStatus::CLEARED,
                'recorded_by_id' => $user->id,
                'remarks' => 'Sample payment against the first bill.',
            ]));

            PaymentAllocation::withoutEvents(fn () => PaymentAllocation::create([
                'receipt_id' => $receipt->id,
                'invoice_id' => $first->id,
                'amount' => 20000,
            ]));

            CreditDebitNote::withoutEvents(fn () => CreditDebitNote::create([
                'note_number' => 'SAMPLE/CN/01',
                'type' => NoteType::CREDIT,
                'invoice_id' => $second->id,
                'customer_id' => $customer->id,
                'amount' => 2000,
                'gst_amount' => 0,
                'reason' => 'Rate difference on the second bill.',
                'status' => NoteStatus::APPROVED->value,
            ]));
        });
    }

    public function down(): void
    {
        $customer = Customer::query()->where('customer_code', 'SAMPLE-LEDGER')->first();
        if (! $customer) {
            return;
        }

        CreditDebitNote::query()->where('customer_id', $customer->id)->forceDelete();
        $receipts = PaymentReceipt::query()->where('customer_id', $customer->id)->pluck('id');
        PaymentAllocation::query()->whereIn('receipt_id', $receipts)->forceDelete();
        PaymentReceipt::query()->whereIn('id', $receipts)->forceDelete();
        Invoice::query()->where('customer_id', $customer->id)->forceDelete();
        SalesOrder::query()->where('customer_id', $customer->id)->where('so_number', 'SAMPLE-SO-LEDGER')->forceDelete();
        $customer->forceDelete();
    }

    private function invoice(SalesOrder $order, Customer $customer, string $number, float $taxable, float $gst, float $grand, $date, InvoiceStatus $status): Invoice
    {
        $half = round($gst / 2, 2);

        return Invoice::withoutEvents(fn () => Invoice::create([
            'invoice_number' => $number,
            'type' => InvoiceType::TAX_B2B,
            'so_id' => $order->id,
            'customer_id' => $customer->id,
            'invoice_date' => $date->toDateString(),
            'due_date' => $date->copy()->addDays(30)->toDateString(),
            'place_of_supply_state_code' => '33',
            'total_taxable' => $taxable,
            'cgst' => $half,
            'sgst' => round($gst - $half, 2),
            'igst' => 0,
            'grand_total' => $grand,
            'amount_in_words' => 'Sample',
            'status' => $status,
        ]));
    }
};

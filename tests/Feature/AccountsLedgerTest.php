<?php

namespace Tests\Feature;

use App\Enums\PaymentMode;
use App\Enums\PaymentReceiptStatus;
use App\Enums\UserType;
use App\Livewire\Accounts\LedgerPage;
use App\Models\PaymentAllocation;
use App\Models\PaymentReceipt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\CreatesGarrisolWorld;
use Tests\TestCase;

class AccountsLedgerTest extends TestCase
{
    use CreatesGarrisolWorld;
    use RefreshDatabase;

    public function test_customer_list_opens_a_debit_and_credit_statement(): void
    {
        $this->seedFoundation();
        $user = $this->makeUser(UserType::ACCOUNTS, 'acct-led@test.in');
        $customer = $this->makeCustomer($user);
        $product = $this->makeProduct();
        $order = $this->makeApprovedOrder($user, $customer, $product, 10, 1000);
        $invoice = $this->coverOrderWithInvoice($order, 11800);

        $receipt = PaymentReceipt::withoutEvents(fn () => PaymentReceipt::create([
            'receipt_number' => 'RCT-LED-1',
            'customer_id' => $customer->id,
            'receipt_date' => now()->toDateString(),
            'amount' => 5000,
            'mode' => PaymentMode::NEFT,
            'reference_no' => 'UTR-LED-1',
            'status' => PaymentReceiptStatus::CLEARED,
            'recorded_by_id' => $user->id,
        ]));
        PaymentAllocation::withoutEvents(fn () => PaymentAllocation::create([
            'receipt_id' => $receipt->id,
            'invoice_id' => $invoice->id,
            'amount' => 5000,
        ]));

        Livewire::actingAs($user)
            ->test(LedgerPage::class)
            ->assertSee('They owe us')
            ->assertSee($customer->name)
            ->assertSee('View ledger')
            ->set('customer', $customer->id)
            ->assertSee('Goods sold')
            ->assertSee('Payment received')
            ->assertSee($invoice->invoice_number);
    }
}

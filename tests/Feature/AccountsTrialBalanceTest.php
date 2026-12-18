<?php

namespace Tests\Feature;

use App\Enums\PaymentMode;
use App\Enums\PaymentReceiptStatus;
use App\Enums\UserType;
use App\Livewire\Accounts\TrialBalancePage;
use App\Models\PaymentAllocation;
use App\Models\PaymentReceipt;
use App\Services\TrialBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\CreatesGarrisolWorld;
use Tests\TestCase;

class AccountsTrialBalanceTest extends TestCase
{
    use CreatesGarrisolWorld;
    use RefreshDatabase;

    public function test_trial_balance_debits_equal_credits(): void
    {
        $this->seedFoundation();
        $user = $this->makeUser(UserType::ACCOUNTS, 'acct-tb@test.in');
        $customer = $this->makeCustomer($user);
        $product = $this->makeProduct();
        $order = $this->makeApprovedOrder($user, $customer, $product, 10, 1000);
        $invoice = $this->coverOrderWithInvoice($order, 11800);

        $receipt = PaymentReceipt::withoutEvents(fn () => PaymentReceipt::create([
            'receipt_number' => 'RCT-TB-1',
            'customer_id' => $customer->id,
            'receipt_date' => now()->toDateString(),
            'amount' => 5000,
            'mode' => PaymentMode::NEFT,
            'reference_no' => 'UTR-TB-1',
            'status' => PaymentReceiptStatus::CLEARED,
            'recorded_by_id' => $user->id,
        ]));
        PaymentAllocation::withoutEvents(fn () => PaymentAllocation::create([
            'receipt_id' => $receipt->id,
            'invoice_id' => $invoice->id,
            'amount' => 5000,
        ]));

        $book = app(TrialBalanceService::class)->asOn(now()->toDateString());
        $this->assertEquals($book['debit'], $book['credit']);
        $bank = collect($book['groups'])->firstWhere('title', 'Assets')['rows'][0];
        $this->assertSame('Bank', $bank['particular']);
        $this->assertGreaterThan(0, $bank['debit']);
        $this->assertEquals(0, $bank['credit']);

        Livewire::actingAs($user)
            ->test(TrialBalancePage::class)
            ->assertSee($customer->name)
            ->assertSee('Credit sales')
            ->assertSee('Grand total')
            ->assertSee('Capital')
            ->assertSee('Bank');
    }
}

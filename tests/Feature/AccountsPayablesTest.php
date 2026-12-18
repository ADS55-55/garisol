<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Livewire\Accounts\PayablesPage;
use App\Livewire\Accounts\PaySundryPage;
use App\Models\ExpenseHead;
use App\Models\SupplierPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\CreatesGarrisolWorld;
use Tests\TestCase;

class AccountsPayablesTest extends TestCase
{
    use CreatesGarrisolWorld;
    use RefreshDatabase;

    public function test_payables_opens_with_grn_and_sundry_choices(): void
    {
        $this->seedFoundation();
        $user = $this->makeUser(UserType::ACCOUNTS, 'acct-pay@test.in');

        Livewire::actingAs($user)
            ->test(PayablesPage::class)
            ->assertSee('Against GRN')
            ->assertSee('Sundry expense')
            ->assertSee('Open balances');
    }

    public function test_sundry_payment_records_the_mode(): void
    {
        $this->seedFoundation();
        $user = $this->makeUser(UserType::ACCOUNTS, 'acct-sun@test.in');
        $head = ExpenseHead::create(['name' => 'Rent', 'is_active' => true]);

        Livewire::actingAs($user)
            ->test(PaySundryPage::class)
            ->set('expenseHeadId', $head->id)
            ->set('amount', '1500')
            ->set('mode', 'CASH')
            ->set('paidOn', now()->toDateString())
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(SupplierPayment::query()->where('kind', 'sundry')->where('mode', 'CASH')->where('amount', 1500)->exists());
    }
}

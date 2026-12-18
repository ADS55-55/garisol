<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Livewire\Accounts\RaiseNotePage;
use App\Livewire\Ops\NotesPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\CreatesGarrisolWorld;
use Tests\TestCase;

class AccountsNotesTest extends TestCase
{
    use CreatesGarrisolWorld;
    use RefreshDatabase;

    public function test_credit_note_home_opens_a_customer_and_invoice_form(): void
    {
        $this->seedFoundation();
        $user = $this->makeUser(UserType::ACCOUNTS, 'acct-note@test.in');
        $customer = $this->makeCustomer($user);
        $product = $this->makeProduct();
        $order = $this->makeApprovedOrder($user, $customer, $product, 10, 1000);
        $invoice = $this->coverOrderWithInvoice($order, 11800);

        Livewire::actingAs($user)
            ->test(NotesPage::class)
            ->assertSee('Raise credit note')
            ->assertSee('History')
            ->assertSee('Approved');

        Livewire::actingAs($user)
            ->test(RaiseNotePage::class)
            ->set('customerId', $customer->id)
            ->assertSee($invoice->invoice_number)
            ->assertSee('Against invoice');
    }
}

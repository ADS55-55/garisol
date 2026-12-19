<?php

namespace Tests\Feature;

use App\Livewire\Control\Masters\LedgerAccountsPanel;
use App\Models\LedgerAccount;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AccountsMasterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(AdminSeeder::class);
    }

    public function test_accounts_master_locks_the_primary_books_and_accepts_new_accounts(): void
    {
        $admin = User::query()->where('email', 'admin@garrisol.in')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('control.masters'))
            ->assertOk()
            ->assertSee('Accounts')
            ->assertSee('Receivable, payable, purchase, sales, and GST.');

        $this->actingAs($admin)
            ->get(route('control.masters.show', 'accounts'))
            ->assertOk()
            ->assertSee('Accounts receivable')
            ->assertSee('Input CGST')
            ->assertSee('Input SGST')
            ->assertSee('Input IGST')
            ->assertSee('Assets')
            ->assertSee('Liabilities')
            ->assertSee('Income')
            ->assertSee('Expenses')
            ->assertDontSee('Accounts payable')
            ->assertDontSee('Purchase')
            ->assertDontSee('CESS');

        Livewire::actingAs($admin)
            ->test(LedgerAccountsPanel::class)
            ->assertSee('Accounts receivable')
            ->call('showGroup', 'liability')
            ->assertSee('Accounts payable')
            ->assertSee('Output CGST')
            ->assertSee('Output SGST')
            ->assertSee('Output IGST')
            ->assertDontSee('Accounts receivable')
            ->call('showGroup', 'income')
            ->assertSee('Sales')
            ->assertDontSee('Output CGST')
            ->call('showGroup', 'expense')
            ->assertSee('Purchase')
            ->assertDontSee('Sales');

        $receivable = LedgerAccount::query()->where('code', 'accounts_receivable')->firstOrFail();
        $this->assertTrue($receivable->is_system);

        Livewire::actingAs($admin)
            ->test(LedgerAccountsPanel::class)
            ->call('delete', $receivable->id)
            ->assertSee('This account is part of the books and stays.');

        $this->assertNotSoftDeleted('ledger_accounts', ['id' => $receivable->id]);

        Livewire::actingAs($admin)
            ->test(LedgerAccountsPanel::class)
            ->call('openCreate')
            ->set('name', 'Packing')
            ->set('group', 'expense')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Packing');

        $roundOff = LedgerAccount::query()->where('name', 'Packing')->firstOrFail();
        $this->assertFalse($roundOff->is_system);
        $this->assertSame('expense', $roundOff->group->value);

        Livewire::actingAs($admin)
            ->test(LedgerAccountsPanel::class)
            ->call('openEdit', $roundOff->id)
            ->set('name', 'Packing')
            ->set('group', 'income')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('income', $roundOff->fresh()->group->value);

        Livewire::actingAs($admin)
            ->test(LedgerAccountsPanel::class)
            ->call('delete', $roundOff->id);

        $this->assertSoftDeleted('ledger_accounts', ['id' => $roundOff->id]);
    }
}

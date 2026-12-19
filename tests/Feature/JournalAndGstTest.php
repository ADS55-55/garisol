<?php

namespace Tests\Feature;

use App\Livewire\Accounts\GstPage;
use App\Livewire\Accounts\JournalPage;
use App\Models\Journal;
use App\Models\LedgerAccount;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\CreatesGarrisolWorld;
use Tests\TestCase;

class JournalAndGstTest extends TestCase
{
    use CreatesGarrisolWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedFoundation();
        $this->seed(AdminSeeder::class);
    }

    public function test_journals_post_only_to_accounts_you_create_and_gst_shows_the_difference(): void
    {
        $admin = User::query()->where('email', 'admin@garrisol.in')->firstOrFail();
        $freight = LedgerAccount::create([
            'name' => 'Freight',
            'group' => 'expense',
            'is_system' => false,
            'is_active' => true,
        ]);
        $roundOff = LedgerAccount::create([
            'name' => 'Round off',
            'group' => 'income',
            'is_system' => false,
            'is_active' => true,
        ]);
        $sales = LedgerAccount::query()->where('code', 'sales')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('accounts.journals'))
            ->assertOk()
            ->assertSee('New Journal')
            ->assertSee('Freight')
            ->assertSee('Reverse journal date')
            ->assertDontSee('Accounts receivable');

        Livewire::actingAs($admin)
            ->test(JournalPage::class)
            ->set('notes', 'Freight adjustment')
            ->set('lines.0.account_id', (string) $freight->id)
            ->set('lines.0.debit', '500')
            ->set('lines.1.account_id', (string) $roundOff->id)
            ->set('lines.1.credit', '500')
            ->call('save')
            ->assertHasNoErrors();

        $journal = Journal::query()->where('journal_no', 'JNL-0001')->firstOrFail();
        $this->assertSame('Freight adjustment', $journal->notes);
        $this->assertCount(2, $journal->lines);

        Livewire::actingAs($admin)
            ->test(JournalPage::class)
            ->set('notes', 'Not allowed')
            ->set('lines.0.account_id', (string) $sales->id)
            ->set('lines.0.debit', '10')
            ->set('lines.1.account_id', (string) $roundOff->id)
            ->set('lines.1.credit', '10')
            ->call('save')
            ->assertHasErrors(['lines.0.account_id']);

        $this->assertSame(1, Journal::query()->count());

        $admin = User::query()->where('email', 'admin@garrisol.in')->firstOrFail();
        $customer = $this->makeCustomer($admin);
        $product = $this->makeProduct();
        $order = $this->makeApprovedOrder($admin, $customer, $product, 10, 100);
        $this->coverOrderWithInvoice($order, 1180);

        $this->actingAs($admin)
            ->get(route('accounts.gst'))
            ->assertOk()
            ->assertSee('Output GST')
            ->assertSee('Input GST')
            ->assertSee('Difference')
            ->assertSee('Total output GST')
            ->assertSee('₹90.00');

        Livewire::actingAs($admin)
            ->test(GstPage::class)
            ->assertSee('GST payable')
            ->assertSee('Total input GST')
            ->assertSee('₹180.00')
            ->assertSee('₹0.00');
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_each_staff_role_lands_on_its_workspace_and_sees_only_allowed_tiles(): void
    {
        $this->assertLanding('admin@garrisol.in', 'command.overview', ['CMD', 'CRM', 'OPS', 'INV', 'ACCTS', 'HR', 'RPT', 'CTRL'], []);
        $this->assertLanding('head@garrisol.in', 'crm.customers', ['CMD', 'CRM', 'OPS', 'CTRL'], ['INV', 'ACCTS', 'HR', 'RPT']);
        $this->assertLanding('inventory@garrisol.in', 'inv.stock', ['OPS', 'INV', 'CTRL'], ['CMD', 'ACCTS', 'HR', 'RPT']);
        $this->assertLanding('accounts@garrisol.in', 'accounts.receivables', ['CMD', 'CRM', 'OPS', 'ACCTS', 'RPT'], ['INV', 'HR']);
        $this->assertLanding('hr@garrisol.in', 'hr.dashboard', ['HR', 'RPT'], ['CMD', 'CRM', 'OPS', 'INV', 'ACCTS', 'CTRL']);
        $this->assertLanding('management@garrisol.in', 'command.overview', ['CMD', 'CRM', 'OPS', 'ACCTS', 'RPT', 'CTRL'], ['INV', 'HR']);
        $this->assertLanding('invoicing@garrisol.in', 'ops.invoicing', ['CRM', 'OPS'], ['CMD', 'INV', 'ACCTS', 'HR', 'RPT', 'CTRL']);
        $this->assertLanding('dispatch@garrisol.in', 'ops.dispatch', ['OPS', 'INV'], ['CMD', 'CRM', 'ACCTS', 'HR', 'RPT', 'CTRL']);

        $agent = User::where('email', 'agent@garrisol.in')->firstOrFail();
        $this->actingAs($agent)
            ->get('/dashboard')
            ->assertRedirect(route('portal.today'));
    }

    public function test_old_inventory_and_accounts_urls_redirect_and_new_screens_open(): void
    {
        $admin = User::where('email', 'admin@garrisol.in')->firstOrFail();

        $this->actingAs($admin)
            ->get('/ops/inventory/stock?belowReorder=1')
            ->assertRedirect('/inv/stock?belowReorder=1');

        $this->actingAs($admin)
            ->get('/ops/accounts/receivables')
            ->assertRedirect('/accounts/receivables');

        $this->actingAs($admin)
            ->get(route('ops.inventory.adjustments'))
            ->assertRedirect(route('inv.adjustments'));

        $this->actingAs($admin)
            ->get(route('inv.stock'))
            ->assertOk()
            ->assertSee('Current Stock');

        foreach (['inv.quarantine', 'inv.batches', 'inv.alerts', 'inv.purchase-orders', 'inv.inward', 'inv.outward', 'inv.returns', 'inv.adjustments', 'inv.samples'] as $name) {
            $this->actingAs($admin)->get(route($name))->assertOk();
        }

        $this->actingAs($admin)
            ->get(route('accounts.notes', ['type' => 'credit']))
            ->assertOk()
            ->assertSee('Credit Notes');

        $this->actingAs($admin)
            ->get(route('accounts.notes', ['type' => 'debit']))
            ->assertOk()
            ->assertSee('Debit Notes');

        foreach (['accounts.receivables', 'accounts.receipts', 'accounts.cheques', 'accounts.ledger', 'accounts.tally', 'crm.team', 'crm.visits', 'crm.visit-reports', 'crm.followups', 'crm.pipeline', 'crm.customers', 'control.pricing.buyer', 'control.pricing.supplier'] as $name) {
            $this->actingAs($admin)->get(route($name))->assertOk();
        }

        foreach (['command.overview', 'command.inbox', 'command.sales-analysis', 'command.collections', 'command.inventory', 'command.intelligence', 'command.performance', 'command.targets', 'command.approvals'] as $name) {
            $this->actingAs($admin)->get(route($name))->assertOk();
        }

        $this->actingAs($admin)
            ->get(route('command.inbox'))
            ->assertOk()
            ->assertSee('Action Inbox')
            ->assertDontSee('This module is coming soon.');

        $this->actingAs($admin)
            ->get('/ops/invoices?cash_sale=1')
            ->assertOk()
            ->assertSee('Cash Sale');
    }

    public function test_sales_head_cannot_open_hr_and_inventory_cannot_open_accounts(): void
    {
        $head = User::where('email', 'head@garrisol.in')->firstOrFail();
        $inventory = User::where('email', 'inventory@garrisol.in')->firstOrFail();

        $this->actingAs($head)->get(route('hr.dashboard'))->assertForbidden();
        $this->actingAs($inventory)->get(route('accounts.receivables'))->assertForbidden();
        $this->actingAs($head)->get(route('reports.sales'))->assertForbidden();
    }

    /**
     * @param  list<string>  $visible
     * @param  list<string>  $hidden
     */
    private function assertLanding(string $email, string $home, array $visible, array $hidden): void
    {
        $user = User::where('email', $email)->firstOrFail();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route($home));

        $response = $this->actingAs($user)->get(route($home));
        $response->assertOk();

        foreach ($visible as $short) {
            $response->assertSee('<span>'.$short.'</span>', false);
        }

        foreach ($hidden as $short) {
            $response->assertDontSee('<span>'.$short.'</span>', false);
        }
    }
}

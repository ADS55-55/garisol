<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\UserType;
use App\Models\Customer;
use App\Models\PaymentTerm;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_lands_on_command_overview_and_sees_full_shell(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@garrisol.in')->firstOrFail();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertRedirect(route('command.overview'));

        $this->actingAs($admin)
            ->get(route('command.overview'))
            ->assertOk()
            ->assertSee('CMD')
            ->assertSee('CRM')
            ->assertSee('OPS')
            ->assertSee('CTRL')
            ->assertSee('Overview')
            ->assertSee('Approvals');

        $this->actingAs($admin)
            ->get(route('control.masters'))
            ->assertOk()
            ->assertSee('Masters');
    }

    public function test_agent_lands_on_portal_and_cannot_view_foreign_customer(): void
    {
        $this->seed(DatabaseSeeder::class);

        $agent = User::where('email', 'agent@garrisol.in')->firstOrFail();
        $foreignCustomer = Customer::query()
            ->where('owner_id', '!=', $agent->id)
            ->firstOrFail();

        $this->actingAs($agent)
            ->get('/dashboard')
            ->assertRedirect(route('portal.today'));

        $this->actingAs($agent)
            ->get(route('portal.home'))
            ->assertOk()
            ->assertSee('Field portal')
            ->assertDontSee('Masters');

        $this->actingAs($agent)
            ->get(route('control.masters'))
            ->assertForbidden();

        $this->actingAs($agent)
            ->get(route('customers.show', $foreignCustomer))
            ->assertForbidden();
    }

    public function test_owned_by_scope_filters_agent_customers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $agent = User::where('email', 'agent@garrisol.in')->firstOrFail();
        $admin = User::where('email', 'admin@garrisol.in')->firstOrFail();

        $agentCount = Customer::query()->ownedBy($agent)->count();
        $adminCount = Customer::query()->ownedBy($admin)->count();

        $this->assertGreaterThan(0, $agentCount);
        $this->assertGreaterThan($agentCount, $adminCount);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Livewire\Control\UsersRolesPage;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UsersAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_login_is_tied_to_an_employee_and_only_the_chosen_access(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->admin();
        $employee = Employee::query()->create([
            'employee_code' => 'EMP-041',
            'name' => 'Ravi Kumar',
            'email' => 'ravi@garrisol.in',
            'phone' => '9000000041',
            'status' => 'active',
        ]);

        Livewire::actingAs($admin)->test(UsersRolesPage::class)
            ->call('openCreateUser')
            ->set('userForm.employee_id', $employee->id)
            ->set('userForm.password', 'password-1A')
            ->call('toggleAccess', 'customers.view')
            ->call('saveUser')
            ->assertHasNoErrors();

        $user = User::query()->where('email', 'ravi@garrisol.in')->firstOrFail();
        $this->assertSame(UserType::MANAGEMENT, $user->user_type);
        $this->assertSame($user->id, $employee->fresh()->user_id);
        $this->assertTrue($user->can('customers.view'));
        $this->assertFalse($user->can('orders.view'));

        $log = AuditLog::query()->where('action', 'user.created')->where('entity_id', $user->id)->first();
        $this->assertNotNull($log);
        $this->assertSame('ravi@garrisol.in', $log->after['email']);
    }

    public function test_only_a_super_admin_can_create_a_super_admin(): void
    {
        $this->seed(RoleSeeder::class);
        $staff = User::factory()->create([
            'user_type' => UserType::MANAGEMENT,
            'is_active' => true,
        ]);
        $staff->givePermissionTo(['users.view', 'users.create', 'users.edit']);

        Livewire::actingAs($staff)->test(UsersRolesPage::class)
            ->set('accountKind', 'super')
            ->set('userForm.name', 'Second Admin')
            ->set('userForm.email', 'second@garrisol.in')
            ->set('userForm.password', 'password-1A')
            ->call('saveUser')
            ->assertForbidden();

        $this->assertNull(User::query()->where('email', 'second@garrisol.in')->first());
    }

    public function test_third_party_sales_agency_stores_commission_and_is_audited(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(UsersRolesPage::class)
            ->call('openCreateUser')
            ->call('setAccountKind', 'agency')
            ->set('userForm.name', 'South Agency')
            ->set('userForm.email', 'agency@garrisol.in')
            ->set('userForm.password', 'password-1A')
            ->set('userForm.agency_name', 'South Colours')
            ->set('userForm.commission_pct', 4.5)
            ->set('userForm.territory', 'Madurai')
            ->set('userForm.agreement_valid_till', now()->addYear()->toDateString())
            ->call('toggleWorkspace', 'CRM')
            ->call('saveUser')
            ->assertHasNoErrors();

        $user = User::query()->where('email', 'agency@garrisol.in')->firstOrFail();
        $this->assertSame(UserType::AGENT, $user->user_type);
        $this->assertSame('South Colours', $user->agency_name);
        $this->assertSame('Madurai', $user->territory);
        $this->assertTrue($user->can('customers.view'));
        $this->assertTrue(AuditLog::query()->where('action', 'user.created')->where('entity_id', $user->id)->exists());
    }

    private function admin(): User
    {
        $user = User::factory()->create([
            'email' => 'admin@garrisol.in',
            'user_type' => UserType::ADMIN,
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $user->assignRole('ADMIN');

        return $user;
    }
}

<?php

namespace App\Livewire\Control;

use App\Enums\UserType;
use App\Http\Requests\Control\StoreUserRequest;
use App\Http\Requests\Control\SyncRolePermissionsRequest;
use App\Http\Requests\Control\UpdateUserRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\OrgUnit;
use App\Models\User;
use App\Enums\OrgUnitType;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Layout('layouts.garrisol')]
#[Title('Users & Roles')]
class UsersRolesPage extends Component
{
    use AuthorizesRequests;
    use WithDataTable;
    use WithPagination;

    public string $workspace = 'CONTROL';

    #[Url]
    public string $tab = 'users';

    public bool $showUserModal = false;

    public ?int $editingUserId = null;

    public array $userForm = [];

    public string $selectedRole = 'ADMIN';

    public array $rolePermissions = [];

    public string $typeFilter = '';

    public string $roleFilter = '';

    public string $activeFilter = 'active';

    public string $roleName = '';

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
        if ($this->tab === 'audit') {
            $this->redirect(route('control.audit'), navigate: true);

            return;
        }
        $this->sortField = 'name';
        $this->sortDirection = 'asc';
        $this->resetUserForm();
        $this->loadRolePermissions();
    }

    public function setTab(string $tab): void
    {
        if ($tab === 'audit') {
            $this->redirect(route('control.audit'), navigate: true);

            return;
        }
        $this->tab = $tab;
        $this->resetPage();
        $this->flash = '';
    }

    public function openCreateUser(): void
    {
        $this->authorize('create', User::class);
        $this->resetValidation();
        $this->flash = '';
        $this->editingUserId = null;
        $this->resetUserForm();
        $this->userForm['employee_code'] = $this->nextEmployeeCode($this->userForm['user_type']);
        $this->showUserModal = true;
    }

    public function closeUserModal(): void
    {
        $this->showUserModal = false;
        $this->editingUserId = null;
        $this->resetValidation();
        $this->resetUserForm();
    }

    public function openEditUser(int $userId): void
    {
        $user = User::findOrFail($userId);
        $this->authorize('update', $user);

        $this->resetValidation();
        $this->flash = '';
        $this->editingUserId = $user->id;
        $this->userForm = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'password' => '',
            'user_type' => $user->user_type?->value,
            'phone' => $user->phone,
            'employee_code' => $user->employee_code,
            'reporting_manager_id' => $user->reporting_manager_id,
            'agency_name' => $user->agency_name,
            'commission_pct' => $user->commission_pct,
            'territory' => $user->territory,
            'joining_date' => $user->joining_date?->toDateString(),
            'agreement_valid_till' => $user->agreement_valid_till?->toDateString(),
            'department_id' => $user->department_id,
            'designation_id' => $user->designation_id,
            'branch_id' => $user->branch_id,
            'hr_profile_id' => $user->hr_profile_id,
            'is_active' => $user->is_active,
            'role' => $user->getRoleNames()->first() ?? $user->user_type?->value,
        ];
        $this->showUserModal = true;
    }

    public function updatedUserFormUserType($value): void
    {
        if (! $this->editingUserId) {
            $this->userForm['role'] = $value === UserType::DELIVERY_PERSON->value ? 'DELIVERY' : $value;
            $this->userForm['employee_code'] = $this->nextEmployeeCode($value);
        }
    }

    public function saveUser(): void
    {
        $payload = $this->userForm;
        $payload['is_active'] = (bool) ($payload['is_active'] ?? true);
        foreach (['reporting_manager_id', 'department_id', 'designation_id', 'branch_id', 'hr_profile_id', 'joining_date', 'agreement_valid_till'] as $key) {
            if (($payload[$key] ?? '') === '') {
                $payload[$key] = null;
            }
        }
        if (blank($payload['employee_code'] ?? null)) {
            $payload['employee_code'] = $this->nextEmployeeCode($payload['user_type'] ?? UserType::EMPLOYEE->value);
        }

        if ($this->editingUserId) {
            $user = User::findOrFail($this->editingUserId);
            $this->authorize('update', $user);
            $request = new UpdateUserRequest;
            $validated = Validator::make($payload, $request->rules())->validate();
            if (blank($validated['password'] ?? null)) {
                unset($validated['password']);
            }
            $role = $validated['role'];
            unset($validated['role'], $validated['id']);
            $user->update($validated);
            $user->syncRoles([$role]);
            $this->flash = 'User updated.';
        } else {
            $this->authorize('create', User::class);
            $request = new StoreUserRequest;
            $validated = Validator::make($payload, $request->rules())->validate();
            $role = $validated['role'];
            unset($validated['role']);
            $user = User::create($validated);
            $user->syncRoles([$role]);
            $this->flash = 'User created.';
        }

        $this->closeUserModal();
    }

    public function toggleActive(int $userId): void
    {
        $user = User::findOrFail($userId);
        $this->authorize('update', $user);

        if ($user->id === auth()->id()) {
            $this->flash = 'You cannot deactivate your own account.';

            return;
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $this->flash = 'User deactivated and sessions cleared.';
        } else {
            $this->flash = 'User activated.';
        }
    }

    public function resetPassword(int $userId): void
    {
        $user = User::findOrFail($userId);
        $this->authorize('update', $user);

        $temporary = Str::password(12);
        $user->forceFill(['password' => $temporary])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        $this->flash = "Temporary password for {$user->email}: {$temporary}";
    }

    public function forceLogout(int $userId): void
    {
        $user = User::findOrFail($userId);
        $this->authorize('update', $user);
        DB::table('sessions')->where('user_id', $user->id)->delete();
        app(\App\Services\AuditService::class)->log('logout', User::class, $user->id, null, ['forced' => true], module: 'Users', entityLabel: $user->email);
        $this->flash = "Signed {$user->name} out of every session.";
    }

    public function createRole(): void
    {
        abort_unless(auth()->user()?->can('users.edit'), 403);
        $name = strtoupper(trim($this->roleName));
        Validator::make(['name' => $name], ['name' => ['required', 'string', 'max:40', 'unique:roles,name']])->validate();
        Role::create(['name' => $name, 'guard_name' => 'web']);
        $this->selectedRole = $name;
        $this->roleName = '';
        $this->rolePermissions = [];
        $this->flash = "Role {$name} created.";
    }

    public function cloneRole(): void
    {
        abort_unless(auth()->user()?->can('users.edit'), 403);
        $source = Role::findByName($this->selectedRole);
        $name = strtoupper(trim($this->roleName)) ?: $source->name.'_COPY';
        Validator::make(['name' => $name], ['name' => ['required', 'string', 'max:40', 'unique:roles,name']])->validate();
        $clone = Role::create(['name' => $name, 'guard_name' => 'web']);
        $clone->syncPermissions($source->permissions);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->selectedRole = $name;
        $this->roleName = '';
        $this->loadRolePermissions();
        $this->flash = "Cloned {$source->name} to {$name}.";
    }

    public function selectAllPermissions(): void
    {
        $this->rolePermissions = Permission::orderBy('name')->pluck('name')->all();
    }

    public function clearPermissions(): void
    {
        $this->rolePermissions = [];
    }

    public function updatedSelectedRole(): void
    {
        $this->loadRolePermissions();
    }

    public function loadRolePermissions(): void
    {
        $role = Role::findByName($this->selectedRole);
        $this->rolePermissions = $role->permissions->pluck('name')->all();
    }

    public function togglePermission(string $permission): void
    {
        if (in_array($permission, $this->rolePermissions, true)) {
            $this->rolePermissions = array_values(array_diff($this->rolePermissions, [$permission]));
        } else {
            $this->rolePermissions[] = $permission;
        }
    }

    public function saveRolePermissions(): void
    {
        abort_unless(auth()->user()?->can('users.edit'), 403);

        $payload = [
            'role' => $this->selectedRole,
            'permissions' => $this->rolePermissions,
        ];

        $request = new SyncRolePermissionsRequest;
        Validator::make($payload, $request->rules())->validate();

        $role = Role::findByName($this->selectedRole);
        $before = $role->permissions->pluck('name')->sort()->values()->all();
        $role->syncPermissions($this->rolePermissions);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $after = $role->fresh()->permissions->pluck('name')->sort()->values()->all();

        app(\App\Services\AuditService::class)->log(
            'permission_changed',
            'Spatie\\Permission\\Models\\Role',
            $role->id,
            ['permissions' => $before],
            ['permissions' => $after, 'role' => $role->name],
            module: 'Users',
            entityLabel: $role->name,
        );

        $this->flash = "Permissions synced for {$this->selectedRole}.";
    }

    public function render()
    {
        $allowedSorts = ['name', 'user_type', 'last_login_at', 'is_active', 'owned_customers_count'];
        $sort = in_array($this->sortField, $allowedSorts, true) ? $this->sortField : 'name';

        $users = User::query()
            ->withCount('ownedCustomers')
            ->with('roles')
            ->when($this->search, function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('employee_code', 'like', $term);
                });
            })
            ->when($this->typeFilter !== '', fn ($q) => $q->where('user_type', $this->typeFilter))
            ->when($this->roleFilter !== '', fn ($q) => $q->whereHas('roles', fn ($role) => $role->where('name', $this->roleFilter)))
            ->when($this->activeFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->activeFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy($sort, $this->sortDirection)
            ->paginate($this->perPage);

        $groups = [
            'Command' => ['approvals', 'targets'],
            'CRM' => ['customers', 'visits'],
            'Operations' => ['orders', 'invoices', 'dispatch'],
            'Inventory' => ['inventory'],
            'Accounts' => ['accounts'],
            'HR' => ['hr'],
            'Reports' => ['reports'],
            'Control' => ['masters', 'users', 'audit', 'settings'],
        ];
        $actions = ['view', 'create', 'edit', 'delete', 'approve'];

        return view('livewire.control.users-roles-page', [
            'users' => $users,
            'roles' => Role::orderBy('name')->get(),
            'managers' => User::query()->whereIn('user_type', [UserType::ADMIN, UserType::MANAGEMENT, UserType::SALES_HEAD])->orderBy('name')->get(),
            'departments' => OrgUnit::where('type', OrgUnitType::DEPARTMENT)->where('is_active', true)->orderBy('name')->get(),
            'designations' => OrgUnit::where('type', OrgUnitType::DESIGNATION)->where('is_active', true)->orderBy('name')->get(),
            'branches' => OrgUnit::where('type', OrgUnitType::BRANCH)->where('is_active', true)->orderBy('name')->get(),
            'userTypes' => UserType::cases(),
            'groups' => $groups,
            'actions' => $actions,
            'permissionCount' => Permission::count(),
        ])->layoutData([
            'workspace' => $this->workspace,
            'title' => 'Users & Roles',
        ]);
    }

    private function resetUserForm(): void
    {
        $this->userForm = [
            'id' => null,
            'name' => '',
            'email' => '',
            'password' => '',
            'user_type' => UserType::IN_HOUSE_SALES->value,
            'phone' => '',
            'employee_code' => $this->nextEmployeeCode(UserType::IN_HOUSE_SALES->value),
            'reporting_manager_id' => null,
            'agency_name' => '',
            'commission_pct' => null,
            'territory' => '',
            'joining_date' => null,
            'agreement_valid_till' => null,
            'department_id' => null,
            'designation_id' => null,
            'branch_id' => null,
            'hr_profile_id' => null,
            'is_active' => true,
            'role' => UserType::IN_HOUSE_SALES->value,
        ];
    }

    private function nextEmployeeCode(string $type): string
    {
        $prefix = $type === UserType::AGENT->value ? 'AGT' : 'EMP';
        $latest = User::withTrashed()->where('employee_code', 'like', $prefix.'-%')->orderByDesc('id')->value('employee_code');
        $next = 1;
        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        return sprintf('%s-%03d', $prefix, $next);
    }
}

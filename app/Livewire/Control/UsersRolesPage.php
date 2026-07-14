<?php

namespace App\Livewire\Control;

use App\Enums\UserType;
use App\Http\Requests\Control\StoreUserRequest;
use App\Http\Requests\Control\SyncRolePermissionsRequest;
use App\Http\Requests\Control\UpdateUserRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\AuditLog;
use App\Models\User;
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

    public string $auditUser = '';

    public string $auditEntity = '';

    public string $auditFrom = '';

    public string $auditTo = '';

    public string $flash = '';

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
        $this->sortField = 'name';
        $this->sortDirection = 'asc';
        $this->resetUserForm();
        $this->loadRolePermissions();
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->resetPage();
        $this->resetPage('auditPage');
        $this->flash = '';
    }

    public function openCreateUser(): void
    {
        $this->authorize('create', User::class);
        $this->editingUserId = null;
        $this->resetUserForm();
        $this->showUserModal = true;
    }

    public function openEditUser(int $userId): void
    {
        $user = User::findOrFail($userId);
        $this->authorize('update', $user);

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
            'is_active' => $user->is_active,
            'role' => $user->getRoleNames()->first() ?? $user->user_type?->value,
        ];
        $this->showUserModal = true;
    }

    public function updatedUserFormUserType($value): void
    {
        $this->userForm['role'] = $value;
    }

    public function saveUser(): void
    {
        $payload = $this->userForm;
        $payload['is_active'] = (bool) ($payload['is_active'] ?? true);
        if (($payload['reporting_manager_id'] ?? '') === '') {
            $payload['reporting_manager_id'] = null;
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

        $this->showUserModal = false;
        $this->resetUserForm();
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
        $after = $role->fresh()->permissions->pluck('name')->sort()->values()->all();

        app(\App\Services\AuditService::class)->log(
            'role.permissions_synced',
            'Spatie\\Permission\\Models\\Role',
            $role->id,
            ['permissions' => $before],
            ['permissions' => $after, 'role' => $role->name],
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
            ->orderBy($sort, $this->sortDirection)
            ->paginate($this->perPage);

        $modules = [
            'masters', 'users', 'customers', 'approvals', 'visits', 'orders',
            'dispatch', 'invoices', 'inventory', 'accounts', 'targets', 'settings', 'audit',
        ];
        $actions = ['view', 'create', 'edit', 'delete', 'approve'];

        $audits = collect();
        if ($this->tab === 'audit') {
            $this->authorize('viewAny', AuditLog::class);
            $audits = AuditLog::query()
                ->with('user')
                ->when($this->auditUser !== '', fn ($q) => $q->where('user_id', $this->auditUser))
                ->when($this->auditEntity !== '', fn ($q) => $q->where('entity_type', 'like', '%'.$this->auditEntity.'%'))
                ->when($this->auditFrom !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->auditFrom))
                ->when($this->auditTo !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->auditTo))
                ->latest('created_at')
                ->paginate($this->perPage, pageName: 'auditPage');
        }

        return view('livewire.control.users-roles-page', [
            'users' => $users,
            'roles' => Role::orderBy('name')->get(),
            'managers' => User::query()->whereIn('user_type', [UserType::ADMIN, UserType::SALES_HEAD])->orderBy('name')->get(),
            'userTypes' => UserType::cases(),
            'modules' => $modules,
            'actions' => $actions,
            'audits' => $audits,
            'auditUsers' => User::orderBy('name')->get(['id', 'name']),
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
            'employee_code' => '',
            'reporting_manager_id' => null,
            'agency_name' => '',
            'commission_pct' => null,
            'territory' => '',
            'is_active' => true,
            'role' => UserType::IN_HOUSE_SALES->value,
        ];
    }
}

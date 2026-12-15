<?php

namespace App\Livewire\Control;

use App\Enums\UserType;
use App\Http\Requests\Control\StoreUserRequest;
use App\Http\Requests\Control\SyncRolePermissionsRequest;
use App\Http\Requests\Control\UpdateUserRequest;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Employee;
use App\Models\User;
use App\Services\AuditService;
use App\Support\WorkspaceAccess;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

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

    #[Url(except: 'admin')]
    public string $people = 'admin';

    public string $accountKind = 'admin';

    public ?string $openWorkspace = null;

    /** @var list<string> */
    public array $access = [];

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
        if (! in_array($this->people, ['super', 'admin', 'in_house', 'sales', 'agency'], true)) {
            $this->people = 'admin';
        }
        $this->resetUserForm();
        $this->loadRolePermissions();
    }

    public function setPeople(string $people): void
    {
        $this->people = in_array($people, ['super', 'admin', 'in_house', 'sales', 'agency'], true) ? $people : 'admin';
        $this->tab = 'users';
        $this->resetPage();
    }

    public function setAccountKind(string $kind): void
    {
        $allowed = ['admin', 'in_house', 'sales', 'agency'];
        if ($this->actorIsSuperAdmin()) {
            $allowed[] = 'super';
        }
        if (! in_array($kind, $allowed, true)) {
            return;
        }
        $this->accountKind = $kind;
    }

    public function updatedUserFormEmployeeId($value): void
    {
        if (! $value) {
            return;
        }

        $employee = Employee::query()->with(['department', 'branch', 'manager.user'])->find($value);
        if (! $employee) {
            return;
        }

        $this->userForm['name'] = $employee->name;
        $this->userForm['phone'] = $employee->phone;
        $this->userForm['employee_code'] = $employee->employee_code;
        $this->userForm['department_id'] = $employee->department_id;
        $this->userForm['designation_id'] = $employee->designation_id;
        $this->userForm['branch_id'] = $employee->branch_id;
        $this->userForm['joining_date'] = $employee->date_of_joining?->toDateString();
        $this->userForm['reporting_manager_id'] = $employee->manager?->user_id;
        if (filled($employee->email)) {
            $this->userForm['email'] = $employee->email;
        }
    }

    public function openWorkspacePanel(string $workspaceId): void
    {
        $this->openWorkspace = $this->openWorkspace === $workspaceId ? null : $workspaceId;
    }

    public function toggleWorkspace(string $workspaceId): void
    {
        $permissions = WorkspaceAccess::permissionsFor($workspaceId);
        if (WorkspaceAccess::workspaceIsComplete($workspaceId, $this->access)) {
            $this->access = array_values(array_diff($this->access, $permissions));
        } else {
            $this->access = array_values(array_unique([...$this->access, ...$permissions]));
        }
        $this->openWorkspace = $workspaceId;
    }

    public function toggleAccess(string $permission): void
    {
        if (in_array($permission, $this->access, true)) {
            $this->access = array_values(array_diff($this->access, [$permission]));
        } else {
            $this->access[] = $permission;
        }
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
        $this->accountKind = 'admin';
        $this->openWorkspace = null;
        $this->access = [];
        $this->resetUserForm();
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
        $this->accountKind = $this->kindFor($user);
        if ($user->user_type === UserType::ADMIN) {
            abort_unless($this->actorIsSuperAdmin(), 403);
        }
        $this->openWorkspace = null;
        $this->access = $user->getAllPermissions()->pluck('name')->unique()->values()->all();
        $employee = Employee::query()->where('user_id', $user->id)->first();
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
            'employee_id' => $employee?->id,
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

    public function saveUser(AuditService $audit): void
    {
        $isAgency = $this->accountKind === 'agency';
        $isSuper = $this->accountKind === 'super';
        $existing = $this->editingUserId ? User::findOrFail($this->editingUserId) : null;
        if ($isSuper || $existing?->user_type === UserType::ADMIN) {
            abort_unless($this->actorIsSuperAdmin(), 403);
        }

        if ($isAgency) {
            Validator::make($this->userForm, [
                'agency_name' => ['required', 'string', 'max:160'],
                'commission_pct' => ['required', 'numeric', 'min:0', 'max:100'],
                'territory' => ['required', 'string', 'max:120'],
                'agreement_valid_till' => ['required', 'date'],
            ])->validate();
        } elseif (! $isSuper) {
            Validator::make($this->userForm, [
                'employee_id' => ['required', 'exists:employees,id'],
            ], [
                'employee_id.required' => 'Choose the employee this login belongs to.',
            ])->validate();
            $this->assertEmployeeIsFree((int) $this->userForm['employee_id'], $existing?->id);
        }

        $payload = $this->userForm;
        $employeeId = ($isAgency || $isSuper) ? null : ($payload['employee_id'] ?? null);
        unset($payload['employee_id']);
        $payload['is_active'] = (bool) ($payload['is_active'] ?? true);
        $payload['user_type'] = match ($this->accountKind) {
            'super' => UserType::ADMIN->value,
            'agency' => UserType::AGENT->value,
            'in_house' => UserType::IN_HOUSE_SALES->value,
            'sales' => UserType::SALES_HEAD->value,
            default => UserType::MANAGEMENT->value,
        };
        $payload['role'] = $isSuper ? 'ADMIN' : $this->accessRole();
        foreach (['reporting_manager_id', 'department_id', 'designation_id', 'branch_id', 'hr_profile_id', 'joining_date', 'agreement_valid_till', 'commission_pct'] as $key) {
            if (($payload[$key] ?? '') === '') {
                $payload[$key] = null;
            }
        }
        if ($isAgency) {
            $payload['department_id'] = null;
            $payload['designation_id'] = null;
            $payload['branch_id'] = null;
            $payload['reporting_manager_id'] = null;
            $payload['joining_date'] = null;
        } else {
            $payload['agency_name'] = null;
            $payload['commission_pct'] = null;
            $payload['territory'] = null;
            $payload['agreement_valid_till'] = null;
        }
        if (blank($payload['employee_code'] ?? null)) {
            $payload['employee_code'] = $this->nextEmployeeCode($payload['user_type']);
        }

        if ($existing) {
            $this->authorize('update', $existing);
            $before = $this->userSnapshot($existing);
            $validated = Validator::make($payload, (new UpdateUserRequest)->rules())->validate();
            if (blank($validated['password'] ?? null)) {
                unset($validated['password']);
            }
            $role = $validated['role'];
            unset($validated['role'], $validated['id']);
            $existing->update($validated);
            $this->applyAccess($existing, $role, $isSuper);
            $this->linkEmployee($existing, $employeeId ? (int) $employeeId : null);
            $audit->logModel('user.updated', $existing->fresh(), $before, $this->userSnapshot($existing->fresh()));
            $this->flash = 'User updated.';
        } else {
            $this->authorize('create', User::class);
            $validated = Validator::make($payload, (new StoreUserRequest)->rules())->validate();
            $role = $validated['role'];
            unset($validated['role']);
            $user = User::create($validated);
            $this->applyAccess($user, $role, $isSuper);
            $this->linkEmployee($user, $employeeId ? (int) $employeeId : null);
            $audit->logModel('user.created', $user->fresh(), null, $this->userSnapshot($user->fresh()));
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

        $wasActive = $user->is_active;
        $user->is_active = ! $user->is_active;
        $user->save();

        app(AuditService::class)->logModel(
            $user->is_active ? 'user.activated' : 'user.deactivated',
            $user,
            ['is_active' => $wasActive],
            ['is_active' => $user->is_active],
        );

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
        app(AuditService::class)->log('user.password_reset', User::class, $user->id, null, ['reset' => true], module: 'Users', entityLabel: $user->email);

        $this->flash = "Temporary password for {$user->email}: {$temporary}";
    }

    public function forceLogout(int $userId): void
    {
        $user = User::findOrFail($userId);
        $this->authorize('update', $user);
        DB::table('sessions')->where('user_id', $user->id)->delete();
        app(AuditService::class)->log('logout', User::class, $user->id, null, ['forced' => true], module: 'Users', entityLabel: $user->email);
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
        app(PermissionRegistrar::class)->forgetCachedPermissions();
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
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $after = $role->fresh()->permissions->pluck('name')->sort()->values()->all();

        app(AuditService::class)->log(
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
            ->when($this->people === 'super', fn ($q) => $q->where('user_type', UserType::ADMIN))
            ->when($this->people === 'admin', fn ($q) => $q->whereNotIn('user_type', [UserType::ADMIN, UserType::IN_HOUSE_SALES, UserType::SALES_HEAD, UserType::AGENT]))
            ->when($this->people === 'in_house', fn ($q) => $q->where('user_type', UserType::IN_HOUSE_SALES))
            ->when($this->people === 'sales', fn ($q) => $q->where('user_type', UserType::SALES_HEAD))
            ->when($this->people === 'agency', fn ($q) => $q->where('user_type', UserType::AGENT))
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
            'employees' => Employee::query()
                ->with(['department', 'branch'])
                ->where('status', 'active')
                ->where(function ($query) {
                    $query->whereNull('user_id');
                    if ($this->editingUserId) {
                        $query->orWhere('user_id', $this->editingUserId);
                    }
                })
                ->orderBy('name')
                ->get(),
            'workspaces' => WorkspaceAccess::workspaces(),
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
            'user_type' => UserType::MANAGEMENT->value,
            'phone' => '',
            'employee_code' => '',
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
            'employee_id' => null,
            'role' => 'CUSTOM',
        ];
    }

    private function actorIsSuperAdmin(): bool
    {
        $actor = auth()->user();

        return $actor?->user_type === UserType::ADMIN || $actor?->hasRole('ADMIN');
    }

    private function kindFor(User $user): string
    {
        return match ($user->user_type) {
            UserType::ADMIN => 'super',
            UserType::IN_HOUSE_SALES => 'in_house',
            UserType::SALES_HEAD => 'sales',
            UserType::AGENT => 'agency',
            default => 'admin',
        };
    }

    private function accessRole(): string
    {
        $role = Role::findOrCreate('CUSTOM');
        if ($role->permissions()->count() > 0) {
            $role->syncPermissions([]);
        }

        return 'CUSTOM';
    }

    private function applyAccess(User $user, string $role, bool $keepAdmin): void
    {
        if ($keepAdmin) {
            $user->syncRoles(['ADMIN']);

            return;
        }

        $user->syncRoles([$role]);
        $known = collect(WorkspaceAccess::workspaces())->flatMap(fn (array $workspace) => collect($workspace['items'])->pluck('permission'))->unique();
        $permissions = collect($this->access)->intersect($known)->values()->all();
        $user->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function linkEmployee(User $user, ?int $employeeId): void
    {
        Employee::query()->where('user_id', $user->id)->when($employeeId, fn ($q) => $q->where('id', '!=', $employeeId))->update(['user_id' => null]);
        if ($employeeId) {
            Employee::query()->whereKey($employeeId)->update(['user_id' => $user->id]);
        }
    }

    private function assertEmployeeIsFree(int $employeeId, ?int $userId): void
    {
        $taken = Employee::query()->whereKey($employeeId)->whereNotNull('user_id')->when($userId, fn ($q) => $q->where('user_id', '!=', $userId))->exists();
        if ($taken) {
            throw ValidationException::withMessages([
                'employee_id' => 'That employee already has a login.',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function userSnapshot(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'user_type' => $user->user_type?->value,
            'is_active' => (bool) $user->is_active,
            'employee_code' => $user->employee_code,
            'agency_name' => $user->agency_name,
            'commission_pct' => $user->commission_pct,
            'territory' => $user->territory,
            'access' => $user->getAllPermissions()->pluck('name')->sort()->values()->all(),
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

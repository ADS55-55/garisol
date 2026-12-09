@php
    $type = $userForm['user_type'] ?? '';
@endphp

<div class="gr-content" wire:key="users-roles-root">
    <div class="gr-between" style="margin-bottom:8px;align-items:flex-start">
        <div>
            <h1 class="gr-heading">Users & Roles</h1>
            <p class="gr-subheading">People, their access, and what each role can do.</p>
        </div>
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="gr-tabs">
        <button type="button" class="gr-tab {{ $tab === 'users' ? 'active' : '' }}" wire:click="setTab('users')">Users</button>
        <button type="button" class="gr-tab {{ $tab === 'roles' ? 'active' : '' }}" wire:click="setTab('roles')">Roles & permissions</button>
    </div>

    @if ($tab === 'users')
        <div class="gr-row" style="margin-bottom:12px;flex-wrap:wrap">
            <select class="gr-input sm" style="width:180px" wire:model.live="typeFilter">
                <option value="">All types</option>
                @foreach ($userTypes as $ut)
                    <option value="{{ $ut->value }}">{{ $ut->label() }}</option>
                @endforeach
            </select>
            <select class="gr-input sm" style="width:180px" wire:model.live="roleFilter">
                <option value="">All roles</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->name }}">{{ $role->name }}</option>
                @endforeach
            </select>
            <select class="gr-input sm" style="width:140px" wire:model.live="activeFilter">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
                <option value="all">All</option>
            </select>
        </div>
        <x-data-table-toolbar :search="$search" :per-page="$perPage">
            @can('create', App\Models\User::class)
                <button
                    type="button"
                    class="gr-btn primary"
                    wire:click.prevent="openCreateUser"
                    wire:loading.attr="disabled"
                    wire:target="openCreateUser"
                >
                    <i data-lucide="user-plus"></i>
                    <span wire:loading.remove wire:target="openCreateUser">New user</span>
                    <span wire:loading wire:target="openCreateUser">Opening…</span>
                </button>
            @endcan
        </x-data-table-toolbar>

        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th class="gr-sortable" wire:click="sortBy('name')">User</th>
                        <th>Emp code</th>
                        <th class="gr-sortable" wire:click="sortBy('user_type')">Type</th>
                        <th>Role</th>
                        <th class="gr-sortable" wire:click="sortBy('owned_customers_count')">Customers</th>
                        <th class="gr-sortable" wire:click="sortBy('last_login_at')">Last activity</th>
                        <th class="gr-sortable" wire:click="sortBy('is_active')">Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr wire:key="user-{{ $user->id }}">
                            <td>
                                <div style="font-weight:600">{{ $user->name }}</div>
                                <div class="gr-quiet" style="font-size:11px">{{ $user->email }}</div>
                            </td>
                            <td class="gr-mono">{{ $user->employee_code ?: '—' }}</td>
                            <td><span class="gr-pill info">{{ $user->user_type?->label() }}</span></td>
                            <td>{{ $user->getRoleNames()->first() ?? '—' }}</td>
                            <td class="gr-mono">{{ $user->owned_customers_count }}</td>
                            <td class="gr-muted">{{ ($user->last_activity_at ?? $user->last_login_at)?->timezone('Asia/Kolkata')->format('d M Y H:i') ?? 'Never' }}</td>
                            <td>
                                @if ($user->is_active)
                                    <span class="gr-pill">Active</span>
                                @else
                                    <span class="gr-pill danger">Inactive</span>
                                @endif
                            </td>
                            <td>
                                <div class="gr-row" style="justify-content:flex-end">
                                    @can('update', $user)
                                        <button type="button" class="gr-btn" wire:click="openEditUser({{ $user->id }})">Edit</button>
                                        <button type="button" class="gr-btn" wire:click="resetPassword({{ $user->id }})" wire:confirm="Reset password and clear sessions?">Reset PW</button>
                                        <button type="button" class="gr-btn" wire:click="forceLogout({{ $user->id }})" wire:confirm="Sign this user out everywhere?">Force logout</button>
                                        <button type="button" class="gr-btn {{ $user->is_active ? 'danger' : '' }}" wire:click="toggleActive({{ $user->id }})">
                                            {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="gr-muted">No users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-data-table-pagination :paginator="$users" />
    @endif

    @if ($tab === 'roles')
        <div class="gr-between" style="margin-bottom:16px;flex-wrap:wrap">
            <div class="gr-row" style="flex-wrap:wrap">
                @foreach ($roles as $role)
                    <button type="button"
                        class="gr-btn {{ $selectedRole === $role->name ? 'primary' : '' }}"
                        wire:click="$set('selectedRole', '{{ $role->name }}')">
                        {{ $role->name }}
                    </button>
                @endforeach
            </div>
            @can('users.edit')
                <input class="gr-input sm" style="width:160px" placeholder="Role name" wire:model="roleName">
                <button type="button" class="gr-btn" wire:click="cloneRole">Clone role</button>
                <button type="button" class="gr-btn" wire:click="createRole">New role</button>
                <button type="button" class="gr-btn" wire:click="selectAllPermissions">Select all</button>
                <button type="button" class="gr-btn" wire:click="clearPermissions">Clear</button>
                <button type="button" class="gr-btn primary" wire:click="saveRolePermissions">Save matrix</button>
            @endcan
        </div>

        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Module</th>
                        @foreach ($actions as $action)
                            <th style="text-align:center">{{ strtoupper($action) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($groups as $group => $modules)
                        <tr><td colspan="{{ count($actions) + 1 }}" class="gr-quiet" style="font-size:11px;letter-spacing:.08em;text-transform:uppercase">{{ $group }}</td></tr>
                        @foreach ($modules as $module)
                            <tr>
                                <td style="font-weight:600">{{ $module }}</td>
                                @foreach ($actions as $action)
                                    @php $perm = "{$module}.{$action}"; @endphp
                                    <td style="text-align:center">
                                        <input type="checkbox"
                                            class="gr-check"
                                            @checked(in_array($perm, $rolePermissions, true))
                                            wire:click="togglePermission('{{ $perm }}')"
                                            @disabled(! auth()->user()->can('users.edit'))>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="gr-quiet" style="margin-top:10px;font-size:12px">{{ count($rolePermissions) }} of {{ $permissionCount }} permissions assigned to {{ $selectedRole }}.</p>
    @endif

    <div
        class="gr-modal-backdrop"
        @if (! $showUserModal) style="display:none" @endif
        wire:key="user-modal"
        wire:click.self="closeUserModal"
    >
        <div class="gr-modal wide" wire:click.stop>
            <div class="gr-modal-head">
                <strong>{{ $editingUserId ? 'Edit user' : 'Create user' }}</strong>
                <button type="button" class="gr-icon-btn" wire:click="closeUserModal"><i data-lucide="x"></i></button>
            </div>
            <form wire:submit.prevent="saveUser">
                <div class="gr-modal-body">
                    <div class="gr-grid-2-1" style="grid-template-columns:1fr 1fr;gap:14px">
                        <div>
                            <label class="gr-label">Name</label>
                            <input class="gr-input" wire:model="userForm.name" required>
                            @error('userForm.name') <div class="gr-error">{{ $message }}</div> @enderror
                            @error('name') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Email</label>
                            <input class="gr-input" type="email" wire:model="userForm.email" required>
                            @error('email') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Type</label>
                            <select class="gr-input" wire:model.live="userForm.user_type">
                                @foreach ($userTypes as $ut)
                                    <option value="{{ $ut->value }}">{{ $ut->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="gr-label">Role</label>
                            <select class="gr-input" wire:model="userForm.role">
                                @foreach ($roles as $role)
                                    <option value="{{ $role->name }}">{{ $role->name }}</option>
                                @endforeach
                            </select>
                            @error('role') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Employee code</label>
                            <input class="gr-input" wire:model="userForm.employee_code" readonly>
                        </div>
                        <div>
                            <label class="gr-label">Phone</label>
                            <input class="gr-input" wire:model="userForm.phone">
                        </div>
                        <div>
                            <label class="gr-label">{{ $editingUserId ? 'Password (optional)' : 'Password' }}</label>
                            <input class="gr-input" type="password" wire:model="userForm.password" @if (! $editingUserId) required @endif autocomplete="new-password">
                            @error('password') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>

                        @if ($type === 'AGENT')
                            <div>
                                <label class="gr-label">Agency name</label>
                                <input class="gr-input" wire:model="userForm.agency_name">
                            </div>
                            <div>
                                <label class="gr-label">Commission %</label>
                                <input class="gr-input" type="number" step="0.01" wire:model="userForm.commission_pct">
                            </div>
                            <div>
                                <label class="gr-label">Territory</label>
                                <input class="gr-input" wire:model="userForm.territory">
                            </div>
                            <div>
                                <label class="gr-label">Agreement valid till</label>
                                <input class="gr-input" type="date" wire:model="userForm.agreement_valid_till">
                            </div>
                        @elseif ($type === 'IN_HOUSE_SALES')
                            <div>
                                <label class="gr-label">Reporting manager</label>
                                <select class="gr-input" wire:model="userForm.reporting_manager_id">
                                    <option value="">—</option>
                                    @foreach ($managers as $manager)
                                        <option value="{{ $manager->id }}">{{ $manager->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="gr-label">Branch</label>
                                <select class="gr-input" wire:model="userForm.branch_id">
                                    <option value="">—</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="gr-label">Joining date</label>
                                <input class="gr-input" type="date" wire:model="userForm.joining_date">
                            </div>
                        @elseif ($type !== 'DELIVERY_PERSON')
                            <div>
                                <label class="gr-label">Department</label>
                                <select class="gr-input" wire:model="userForm.department_id">
                                    <option value="">—</option>
                                    @foreach ($departments as $department)
                                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="gr-label">Designation</label>
                                <select class="gr-input" wire:model="userForm.designation_id">
                                    <option value="">—</option>
                                    @foreach ($designations as $designation)
                                        <option value="{{ $designation->id }}">{{ $designation->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="gr-label">Joining date</label>
                                <input class="gr-input" type="date" wire:model="userForm.joining_date">
                            </div>
                            <div>
                                <label class="gr-label">Reporting manager</label>
                                <select class="gr-input" wire:model="userForm.reporting_manager_id">
                                    <option value="">—</option>
                                    @foreach ($managers as $manager)
                                        <option value="{{ $manager->id }}">{{ $manager->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="gr-label">HR profile id</label>
                                <input class="gr-input" wire:model="userForm.hr_profile_id" placeholder="Linked in the HR phase">
                            </div>
                        @endif

                        <div>
                            <label class="gr-label">Status</label>
                            <label class="gr-row" style="height:42px">
                                <input type="checkbox" class="gr-check" wire:model="userForm.is_active"> Active
                            </label>
                        </div>
                    </div>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="closeUserModal">Cancel</button>
                    <button type="submit" class="gr-btn primary" wire:loading.attr="disabled" wire:target="saveUser">
                        <span wire:loading.remove wire:target="saveUser">Save</span>
                        <span wire:loading wire:target="saveUser">Saving…</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

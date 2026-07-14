@php
    $type = $userForm['user_type'] ?? '';
@endphp

<section class="gr-content" wire:key="users-roles">
    <div class="gr-between" style="margin-bottom:8px;align-items:flex-start">
        <div>
            <h1 class="gr-heading">Users & Roles</h1>
            <p class="gr-subheading">Manage accounts, permission matrices, and mutation audit history.</p>
        </div>
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="gr-tabs">
        <button type="button" class="gr-tab {{ $tab === 'users' ? 'active' : '' }}" wire:click="setTab('users')">Users</button>
        <button type="button" class="gr-tab {{ $tab === 'roles' ? 'active' : '' }}" wire:click="setTab('roles')">Roles</button>
        <button type="button" class="gr-tab {{ $tab === 'audit' ? 'active' : '' }}" wire:click="setTab('audit')">Audit Log</button>
    </div>

    @if ($tab === 'users')
        <x-data-table-toolbar :search="$search" :per-page="$perPage">
            @can('create', App\Models\User::class)
                <button type="button" class="gr-btn primary" wire:click="openCreateUser">
                    <i data-lucide="user-plus"></i> New user
                </button>
            @endcan
        </x-data-table-toolbar>

        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th class="gr-sortable" wire:click="sortBy('name')">Name</th>
                        <th class="gr-sortable" wire:click="sortBy('user_type')">Type</th>
                        <th>Role</th>
                        <th class="gr-sortable" wire:click="sortBy('owned_customers_count')">Customers</th>
                        <th class="gr-sortable" wire:click="sortBy('last_login_at')">Last login</th>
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
                            <td><span class="gr-pill info">{{ $user->user_type?->value }}</span></td>
                            <td>{{ $user->getRoleNames()->first() ?? '—' }}</td>
                            <td class="gr-mono">{{ $user->owned_customers_count }}</td>
                            <td class="gr-muted">{{ $user->last_login_at?->timezone('Asia/Kolkata')->format('d M Y H:i') ?? 'Never' }}</td>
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
                                        <button type="button" class="gr-btn {{ $user->is_active ? 'danger' : '' }}" wire:click="toggleActive({{ $user->id }})">
                                            {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="gr-muted">No users found.</td></tr>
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
                </tbody>
            </table>
        </div>
        <p class="gr-quiet" style="margin-top:10px;font-size:12px">{{ count($rolePermissions) }} of {{ $permissionCount }} permissions assigned to {{ $selectedRole }}.</p>
    @endif

    @if ($tab === 'audit')
        <div class="gr-row" style="margin-bottom:14px;flex-wrap:wrap">
            <select class="gr-input sm" style="width:180px" wire:model.live="auditUser">
                <option value="">All users</option>
                @foreach ($auditUsers as $au)
                    <option value="{{ $au->id }}">{{ $au->name }}</option>
                @endforeach
            </select>
            <input type="text" class="gr-input sm" style="width:180px" placeholder="Entity type…" wire:model.live.debounce.300ms="auditEntity">
            <input type="date" class="gr-input sm" style="width:150px" wire:model.live="auditFrom">
            <input type="date" class="gr-input sm" style="width:150px" wire:model.live="auditTo">
        </div>

        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Entity</th>
                        <th>Diff</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($audits as $log)
                        <tr>
                            <td class="gr-muted" style="white-space:nowrap">{{ $log->created_at?->timezone('Asia/Kolkata')->format('d M Y H:i') }}</td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td><span class="gr-pill">{{ $log->action }}</span></td>
                            <td class="gr-mono" style="font-size:11px">{{ class_basename($log->entity_type) }}#{{ $log->entity_id }}</td>
                            <td style="font-size:12px;max-width:420px">
                                @php
                                    $before = $log->before ?? [];
                                    $after = $log->after ?? [];
                                    $keys = collect(array_unique(array_merge(array_keys($before), array_keys($after))))->take(8);
                                @endphp
                                @forelse ($keys as $key)
                                    <div class="gr-row" style="gap:6px;margin-bottom:4px;align-items:flex-start">
                                        <span class="gr-quiet">{{ $key }}</span>
                                        <span class="gr-negative">{{ is_scalar($before[$key] ?? null) || is_null($before[$key] ?? null) ? ($before[$key] ?? '∅') : json_encode($before[$key] ?? null) }}</span>
                                        <span class="gr-quiet">→</span>
                                        <span class="gr-positive">{{ is_scalar($after[$key] ?? null) || is_null($after[$key] ?? null) ? ($after[$key] ?? '∅') : json_encode($after[$key] ?? null) }}</span>
                                    </div>
                                @empty
                                    <span class="gr-quiet">—</span>
                                @endforelse
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="gr-muted">No audit entries.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($audits instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <x-data-table-pagination :paginator="$audits" />
        @endif
    @endif
</section>

@if ($showUserModal)
    <div class="gr-modal-backdrop" wire:click.self="$set('showUserModal', false)">
        <div class="gr-modal wide">
            <div class="gr-modal-head">
                <strong>{{ $editingUserId ? 'Edit user' : 'Create user' }}</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('showUserModal', false)"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-modal-body">
                <div class="gr-grid-2-1" style="grid-template-columns:1fr 1fr;gap:14px">
                    <div>
                        <label class="gr-label">Name</label>
                        <input class="gr-input" wire:model="userForm.name">
                        @error('userForm.name') <div class="gr-error">{{ $message }}</div> @enderror
                        @error('name') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">Email</label>
                        <input class="gr-input" type="email" wire:model="userForm.email">
                        @error('email') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">Type</label>
                        <select class="gr-input" wire:model.live="userForm.user_type">
                            @foreach ($userTypes as $ut)
                                <option value="{{ $ut->value }}">{{ $ut->value }}</option>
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
                        <label class="gr-label">Phone</label>
                        <input class="gr-input" wire:model="userForm.phone">
                    </div>
                    <div>
                        <label class="gr-label">{{ $editingUserId ? 'Password (optional)' : 'Password' }}</label>
                        <input class="gr-input" type="password" wire:model="userForm.password">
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
                    @endif

                    @if ($type === 'IN_HOUSE_SALES')
                        <div>
                            <label class="gr-label">Employee code</label>
                            <input class="gr-input" wire:model="userForm.employee_code">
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
                <button type="button" class="gr-btn" wire:click="$set('showUserModal', false)">Cancel</button>
                <button type="button" class="gr-btn primary" wire:click="saveUser">Save</button>
            </div>
        </div>
    </div>
@endif

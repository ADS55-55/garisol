<div class="gr-content ur-page">
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="ur-bar">
        <div class="ur-pills">
            @foreach ([
                'super' => 'Super admin',
                'admin' => 'Admin users',
                'in_house' => 'In-house',
                'sales' => 'Sales',
                'agency' => 'Sales agency',
            ] as $key => $label)
                <button type="button" class="ur-pill {{ $people === $key && $tab === 'users' ? 'is-on' : '' }}" wire:click="setPeople('{{ $key }}')">{{ $label }}</button>
            @endforeach
        </div>
        <div class="ur-bar-actions">
            <button type="button" class="ur-pill {{ $tab === 'roles' ? 'is-on' : '' }}" wire:click="setTab('roles')">Roles</button>
            @can('create', App\Models\User::class)
                <button type="button" class="gr-btn primary" wire:click.prevent="openCreateUser">New user</button>
            @endcan
        </div>
    </div>

    @if ($tab === 'users')
        <div class="ur-search">
            <input type="search" class="gr-input" placeholder="Search name, email, code…" wire:model.live.debounce.300ms="search">
        </div>

        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th class="gr-sortable" wire:click="sortBy('name')">User</th>
                        <th>Kind</th>
                        <th>Access</th>
                        <th class="gr-sortable" wire:click="sortBy('owned_customers_count')">Customers</th>
                        <th class="gr-sortable" wire:click="sortBy('last_login_at')">Last activity</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        @php
                            $kind = match ($user->user_type) {
                                \App\Enums\UserType::ADMIN => 'Super admin',
                                \App\Enums\UserType::SALES_HEAD => 'Sales',
                                \App\Enums\UserType::IN_HOUSE_SALES => 'In-house',
                                \App\Enums\UserType::AGENT => 'Sales agency',
                                default => 'Admin user',
                            };
                        @endphp
                        <tr wire:key="user-{{ $user->id }}">
                            <td>
                                <div class="ur-name">{{ $user->name }}</div>
                                <div class="gr-quiet">{{ $user->email }}{{ $user->employee_code ? ' · '.$user->employee_code : '' }}</div>
                            </td>
                            <td>{{ $kind }}</td>
                            <td class="gr-quiet">{{ implode(' · ', \App\Support\WorkspaceAccess::shortsFor($user)) ?: '—' }}</td>
                            <td class="gr-mono">{{ $user->owned_customers_count }}</td>
                            <td class="gr-muted">{{ ($user->last_activity_at ?? $user->last_login_at)?->timezone('Asia/Kolkata')->format('d M Y H:i') ?? 'Never' }}</td>
                            <td>
                                <span class="gr-pill {{ $user->is_active ? '' : 'danger' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="cust-actions-col">
                                @can('update', $user)
                                    <button type="button" class="gr-btn" wire:click="openEditUser({{ $user->id }})">Edit</button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="gr-muted">No users in this group.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-data-table-pagination :paginator="$users" />
    @endif

    @if ($tab === 'roles')
        <div class="ur-roles">
            <div class="ur-pills">
                @foreach ($roles as $role)
                    <button type="button" class="ur-pill {{ $selectedRole === $role->name ? 'is-on' : '' }}" wire:click="$set('selectedRole', '{{ $role->name }}')">{{ $role->name }}</button>
                @endforeach
            </div>
            @can('users.edit')
                <div class="ur-role-tools">
                    <input class="gr-input" placeholder="New or clone name" wire:model="roleName">
                    <button type="button" class="gr-btn" wire:click="createRole">New role</button>
                    <button type="button" class="gr-btn" wire:click="cloneRole">Clone</button>
                    <button type="button" class="gr-btn primary" wire:click="saveRolePermissions">Save</button>
                </div>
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
                        <tr><td colspan="{{ count($actions) + 1 }}" class="gr-quiet">{{ $group }}</td></tr>
                        @foreach ($modules as $module)
                            <tr>
                                <td>{{ $module }}</td>
                                @foreach ($actions as $action)
                                    @php $perm = "{$module}.{$action}"; @endphp
                                    <td style="text-align:center">
                                        <input type="checkbox" class="gr-check" @checked(in_array($perm, $rolePermissions, true)) wire:click="togglePermission('{{ $perm }}')" @disabled(! auth()->user()->can('users.edit'))>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($showUserModal)
        @php
            $isAgency = $accountKind === 'agency';
            $picked = $employees->firstWhere('id', (int) ($userForm['employee_id'] ?? 0));
            $isFullAdmin = $accountKind === 'super';
            $actorIsSuper = auth()->user()?->user_type === \App\Enums\UserType::ADMIN || auth()->user()?->hasRole('ADMIN');
        @endphp
        <div class="gr-modal-backdrop" wire:click.self="closeUserModal">
            <div class="gr-modal wide ur-modal">
                <div class="gr-modal-head">
                    <strong>{{ $editingUserId ? 'Edit user' : 'New user' }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="closeUserModal"><i data-lucide="x"></i></button>
                </div>
                <form wire:submit.prevent="saveUser">
                    <div class="gr-modal-body ur-form">
                        <div class="ur-pills">
                            @if ($actorIsSuper)
                                <button type="button" class="ur-pill {{ $accountKind === 'super' ? 'is-on' : '' }}" wire:click="setAccountKind('super')">Super admin</button>
                            @endif
                            <button type="button" class="ur-pill {{ $accountKind === 'admin' ? 'is-on' : '' }}" wire:click="setAccountKind('admin')">Admin user</button>
                            <button type="button" class="ur-pill {{ $accountKind === 'in_house' ? 'is-on' : '' }}" wire:click="setAccountKind('in_house')">In-house</button>
                            <button type="button" class="ur-pill {{ $accountKind === 'sales' ? 'is-on' : '' }}" wire:click="setAccountKind('sales')">Sales</button>
                            <button type="button" class="ur-pill {{ $accountKind === 'agency' ? 'is-on' : '' }}" wire:click="setAccountKind('agency')">Sales agency</button>
                        </div>

                        @unless ($isAgency)
                            <div>
                                <label class="gr-label">Employee</label>
                                <select class="gr-input" wire:model.live="userForm.employee_id">
                                    <option value="">Choose from HR…</option>
                                    @foreach ($employees as $employee)
                                        <option value="{{ $employee->id }}">{{ $employee->name }} · {{ $employee->employee_code }}</option>
                                    @endforeach
                                </select>
                                @error('employee_id') <div class="gr-error">{{ $message }}</div> @enderror
                            </div>
                            @if ($picked)
                                <div class="ur-emp">
                                    <span>{{ $picked->employee_code }}</span>
                                    <span>{{ $picked->department?->name ?: 'No department' }}</span>
                                    <span>{{ $picked->branch?->name ?: 'No branch' }}</span>
                                    <span>{{ $picked->date_of_joining?->format('d M Y') ?: 'No joining date' }}</span>
                                </div>
                            @endif
                        @endunless

                        <div class="ur-grid">
                            <div>
                                <label class="gr-label">Name</label>
                                <input class="gr-input" wire:model="userForm.name">
                                @error('name') <div class="gr-error">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label class="gr-label">Login email</label>
                                <input class="gr-input" type="email" wire:model="userForm.email">
                                @error('email') <div class="gr-error">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label class="gr-label">{{ $editingUserId ? 'New password' : 'Password' }}</label>
                                <input class="gr-input" type="password" wire:model="userForm.password" autocomplete="new-password">
                                @error('password') <div class="gr-error">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label class="gr-label">Phone</label>
                                <input class="gr-input" wire:model="userForm.phone">
                            </div>
                        </div>

                        @if ($isAgency)
                            <div class="ur-grid">
                                <div>
                                    <label class="gr-label">Agency</label>
                                    <input class="gr-input" wire:model="userForm.agency_name">
                                    @error('agency_name') <div class="gr-error">{{ $message }}</div> @enderror
                                </div>
                                <div>
                                    <label class="gr-label">Commission %</label>
                                    <input class="gr-input" type="number" step="0.01" wire:model="userForm.commission_pct">
                                    @error('commission_pct') <div class="gr-error">{{ $message }}</div> @enderror
                                </div>
                                <div>
                                    <label class="gr-label">Territory</label>
                                    <input class="gr-input" wire:model="userForm.territory">
                                    @error('territory') <div class="gr-error">{{ $message }}</div> @enderror
                                </div>
                                <div>
                                    <label class="gr-label">Agreement valid till</label>
                                    <input class="gr-input" type="date" wire:model="userForm.agreement_valid_till">
                                    @error('agreement_valid_till') <div class="gr-error">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        @endif

                        @unless ($isFullAdmin)
                            <div>
                                <div class="gr-label">Access</div>
                                <div class="ur-pills">
                                    @foreach ($workspaces as $workspace)
                                        @php $full = \App\Support\WorkspaceAccess::workspaceIsComplete($workspace['id'], $access); @endphp
                                        <button type="button" class="ur-pill {{ $openWorkspace === $workspace['id'] || $full ? 'is-on' : '' }}" wire:click="openWorkspacePanel('{{ $workspace['id'] }}')">{{ $workspace['label'] }}</button>
                                    @endforeach
                                </div>
                                @if ($openWorkspace)
                                    @php $panel = collect($workspaces)->firstWhere('id', $openWorkspace); @endphp
                                    @if ($panel)
                                        <div class="ur-access">
                                            <label class="gr-row">
                                                <input type="checkbox" class="gr-check" @checked(\App\Support\WorkspaceAccess::workspaceIsComplete($panel['id'], $access)) wire:click="toggleWorkspace('{{ $panel['id'] }}')">
                                                Entire {{ $panel['label'] }}
                                            </label>
                                            <div class="ur-checks">
                                                @foreach ($panel['items'] as $item)
                                                    <label class="gr-row">
                                                        <input type="checkbox" class="gr-check" @checked(in_array($item['permission'], $access, true)) wire:click="toggleAccess('{{ $item['permission'] }}')">
                                                        {{ $item['label'] }}
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                @endif
                            </div>
                        @else
                            <p class="gr-quiet">A super admin can open every workspace. Only a super admin can create one.</p>
                        @endunless

                        <div class="ur-footline">
                            <label class="gr-row">
                                <input type="checkbox" class="gr-check" wire:model="userForm.is_active"> Active
                            </label>
                            @if ($editingUserId)
                                <button type="button" class="gr-btn" wire:click="forceLogout({{ $editingUserId }})">Force logout</button>
                                <button type="button" class="gr-btn" wire:click="resetPassword({{ $editingUserId }})" wire:confirm="Reset this password and sign them out?">Reset password</button>
                            @endif
                        </div>
                    </div>
                    <div class="gr-modal-foot">
                        <button type="button" class="gr-btn" wire:click="closeUserModal">Cancel</button>
                        <button type="submit" class="gr-btn primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

<section class="gr-content" wire:key="admin-users">
    <div class="gr-between" style="margin-bottom:8px;align-items:flex-start">
        <div>
            <h1 class="gr-heading">Users</h1>
            <p class="gr-subheading">Create accounts and assign a user type. Super admin only.</p>
        </div>
    </div>

    @if ($flash)
        <div class="gr-flash" style="margin-bottom:16px">{{ $flash }}</div>
    @endif

    <div class="gr-admin-users-layout">
        <div class="gr-card">
            <div class="gr-section-title">Create user</div>
            <form wire:submit="createUser" class="gr-admin-user-form">
                <div>
                    <label class="gr-label" for="user-name">Name</label>
                    <input class="gr-input" id="user-name" type="text" wire:model="name" required autocomplete="off">
                    @error('name')<div class="gr-error">{{ $message }}</div>@enderror
                </div>

                <div>
                    <label class="gr-label" for="user-email">Email</label>
                    <input class="gr-input" id="user-email" type="email" wire:model="email" required autocomplete="off">
                    @error('email')<div class="gr-error">{{ $message }}</div>@enderror
                </div>

                <div>
                    <label class="gr-label" for="user-password">Password</label>
                    <input class="gr-input" id="user-password" type="password" wire:model="password" required autocomplete="new-password">
                    @error('password')<div class="gr-error">{{ $message }}</div>@enderror
                </div>

                <div>
                    <label class="gr-label" for="user-type">User type</label>
                    <select class="gr-input" id="user-type" wire:model="user_type" required>
                        @foreach ($userTypes as $type)
                            <option value="{{ $type->value }}">{{ $typeLabels[$type->value] ?? $type->value }}</option>
                        @endforeach
                    </select>
                    @error('user_type')<div class="gr-error">{{ $message }}</div>@enderror
                </div>

                <button class="gr-btn primary" type="submit" style="width:100%;height:42px;margin-top:4px">
                    Create user
                </button>
            </form>
        </div>

        <div class="gr-card" style="padding:0;overflow:hidden">
            <div style="padding:18px 20px 0">
                <div class="gr-section-title">All users</div>
            </div>
            <div class="gr-table-wrap" style="border:0;border-radius:0">
                <table class="gr-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr wire:key="admin-user-{{ $user->id }}">
                                <td>
                                    <div style="font-weight:600">{{ $user->name }}</div>
                                    <div class="gr-quiet" style="font-size:11px">{{ $user->email }}</div>
                                </td>
                                <td>
                                    <span class="gr-pill info">{{ $typeLabels[$user->user_type?->value] ?? $user->user_type?->value }}</span>
                                </td>
                                <td>
                                    @if ($user->is_active)
                                        <span class="gr-pill">Active</span>
                                    @else
                                        <span class="gr-pill danger">Inactive</span>
                                    @endif
                                </td>
                                <td style="text-align:right">
                                    @if ($user->id !== auth()->id())
                                        <button
                                            type="button"
                                            class="gr-btn {{ $user->is_active ? 'danger' : '' }}"
                                            wire:click="toggleActive({{ $user->id }})"
                                        >
                                            {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    @else
                                        <span class="gr-quiet" style="font-size:11px">You</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="gr-muted">No users yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($users->hasPages())
                <div style="padding:12px 20px 16px">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>
</section>

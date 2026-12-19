<div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="acct-head" style="text-align:center;margin:8px 0 22px">
        <h1 style="margin:0;font-size:28px;letter-spacing:-.03em;font-weight:600">Accounts</h1>
    </div>

    <div class="pm-tabs" style="grid-template-columns:repeat(4,minmax(0,1fr));margin-bottom:18px">
        @foreach ($groups as $group)
            <button
                type="button"
                class="pm-tab {{ $active === $group ? 'active' : '' }}"
                wire:click="showGroup('{{ $group->value }}')"
            >{{ $group->label() }}</button>
        @endforeach
    </div>

    <div class="gr-between" style="margin-bottom:14px;flex-wrap:wrap">
        <input type="search" class="gr-input" style="max-width:280px" placeholder="Search {{ strtolower($active->label()) }}…" wire:model.live.debounce.300ms="search">
        @can('create', App\Models\LedgerAccount::class)
            <button type="button" class="gr-btn primary" wire:click="openCreate">New account</button>
        @endcan
    </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Account</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($accounts as $account)
                    <tr wire:key="account-{{ $account->id }}">
                        <td style="font-weight:600">
                            {{ $account->name }}
                            @if ($account->is_system)
                                <span class="gr-muted" style="font-weight:500;margin-left:8px">Locked</span>
                            @endif
                        </td>
                        <td>
                            <div class="gr-row" style="justify-content:flex-end">
                                @unless ($account->is_system)
                                    @can('update', $account)
                                        <button type="button" class="gr-btn" wire:click="openEdit({{ $account->id }})">Edit</button>
                                    @endcan
                                    @can('delete', $account)
                                        <button type="button" class="gr-btn danger" wire:click="delete({{ $account->id }})" wire:confirm="Remove this account?">Remove</button>
                                    @endcan
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="gr-muted">No {{ strtolower($active->label()) }} accounts{{ $search !== '' ? ' match that search' : '' }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head">
                    <div>
                        <strong>{{ $editingId ? 'Edit account' : 'New account' }}</strong>
                        <p>Your own accounts are available when you write a journal.</p>
                    </div>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:14px">
                    <div>
                        <label class="gr-label">Name</label>
                        <input class="gr-input" wire:model="name" placeholder="Round off" autocomplete="off">
                        @error('name') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">Group</label>
                        <select class="gr-input" wire:model="group">
                            @foreach ($groups as $group)
                                <option value="{{ $group->value }}">{{ $group->label() }}</option>
                            @endforeach
                        </select>
                        @error('group') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save">Save</button>
                </div>
            </div>
        </div>
    @endif
</div>

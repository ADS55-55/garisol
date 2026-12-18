<div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <x-data-table-toolbar :search="$search" :per-page="$perPage">
        @can('create', App\Models\ExpenseHead::class)
            <button type="button" class="gr-btn primary" wire:click="openCreate">New head</button>
        @endcan
    </x-data-table-toolbar>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($heads as $head)
                    <tr>
                        <td style="font-weight:600">{{ $head->name }}</td>
                        <td>
                            <div class="gr-row" style="justify-content:flex-end">
                                @can('update', $head)
                                    <button type="button" class="gr-btn" wire:click="openEdit({{ $head->id }})">Edit</button>
                                @endcan
                                @can('delete', $head)
                                    <button type="button" class="gr-btn danger" wire:click="delete({{ $head->id }})" wire:confirm="Remove this sundry expense?">Remove</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="gr-muted">No sundry expenses yet. Add Rent, Freight, and the rest you pay outside a supplier bill.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$heads" />

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head">
                    <strong>{{ $editingId ? 'Edit sundry expense' : 'New sundry expense' }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body">
                    <label class="gr-label">Name</label>
                    <input class="gr-input" wire:model="name">
                    @error('name') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save">Save</button>
                </div>
            </div>
        </div>
    @endif
</div>

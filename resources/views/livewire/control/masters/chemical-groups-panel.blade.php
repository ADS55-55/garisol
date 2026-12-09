<div>
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif
    <x-data-table-toolbar :search="$search" :per-page="$perPage">
        @can('create', App\Models\Product::class)
            <button type="button" class="gr-btn primary" wire:click="openCreate">Add</button>
        @endcan
    </x-data-table-toolbar>
    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead><tr><th>Group</th><th>Products</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>
                            <div style="font-weight:600">{{ $row->name }}</div>
                            <div class="gr-quiet">{{ $row->description }}</div>
                        </td>
                        <td class="gr-mono">{{ $row->products_count }}</td>
                        <td><span class="gr-pill {{ $row->is_active ? '' : 'danger' }}">{{ $row->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td>
                            <button type="button" class="gr-btn" wire:click="openEdit({{ $row->id }})">Edit</button>
                            @if ($row->is_active)
                                <button type="button" class="gr-btn" wire:click="deactivate({{ $row->id }})">Deactivate</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="gr-muted">No chemical groups yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$rows" />

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head">
                    <strong>{{ $editingId ? 'Edit chemical group' : 'New chemical group' }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    <div><label class="gr-label">Name</label><input class="gr-input" wire:model="form.name">@error('form.name')<div class="gr-error">{{ $message }}</div>@enderror</div>
                    <div><label class="gr-label">Description</label><textarea class="gr-input" wire:model="form.description"></textarea></div>
                    <label class="gr-row"><input type="checkbox" class="gr-check" wire:model="form.is_active"> Active</label>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save">Save</button>
                </div>
            </div>
        </div>
    @endif
</div>

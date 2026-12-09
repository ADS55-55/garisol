<div>
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif
    <x-data-table-toolbar :search="$search" :per-page="$perPage">
        <button type="button" class="gr-btn primary" wire:click="openCreate">Add</button>
    </x-data-table-toolbar>
    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead><tr><th>Type</th><th>Name</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row->type?->label() }}</td>
                        <td style="font-weight:600">{{ $row->name }}</td>
                        <td><span class="gr-pill {{ $row->is_active ? '' : 'danger' }}">{{ $row->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td>
                            <button type="button" class="gr-btn" wire:click="openEdit({{ $row->id }})">Edit</button>
                            @if ($row->is_active)
                                <button type="button" class="gr-btn" wire:click="deactivate({{ $row->id }})">Deactivate</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="gr-muted">Nothing here yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$rows" />
    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head"><strong>{{ $editingId ? 'Edit' : 'New' }}</strong><button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button></div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    <div>
                        <label class="gr-label">Type</label>
                        <select class="gr-input" wire:model="form.type">
                            @foreach ($types as $type)<option value="{{ $type->value }}">{{ $type->label() }}</option>@endforeach
                        </select>
                    </div>
                    <div><label class="gr-label">Name</label><input class="gr-input" wire:model="form.name">@error('form.name')<div class="gr-error">{{ $message }}</div>@enderror</div>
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

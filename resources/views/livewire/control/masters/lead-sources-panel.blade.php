<div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <x-data-table-toolbar :search="$search" :per-page="$perPage">
        @can('create', App\Models\LeadSource::class)
            <button type="button" class="gr-btn primary" wire:click="openCreate">New source</button>
        @endcan
    </x-data-table-toolbar>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('name')">Name</th>
                    <th class="gr-sortable" wire:click="sortBy('sort_order')">Order</th>
                    <th class="gr-sortable" wire:click="sortBy('is_active')">Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sources as $source)
                    <tr wire:key="lead-source-{{ $source->id }}">
                        <td style="font-weight:600">{{ $source->name }}</td>
                        <td class="gr-mono">{{ $source->sort_order }}</td>
                        <td>
                            @if ($source->is_active)
                                <span class="gr-pill">Active</span>
                            @else
                                <span class="gr-pill danger">Inactive</span>
                            @endif
                        </td>
                        <td>
                            <div class="gr-row" style="justify-content:flex-end">
                                @can('update', $source)
                                    <button type="button" class="gr-btn" wire:click="openEdit({{ $source->id }})">Edit</button>
                                    <button type="button" class="gr-btn" wire:click="toggleActive({{ $source->id }})">
                                        {{ $source->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                @endcan
                                @can('delete', $source)
                                    <button type="button" class="gr-btn danger" wire:click="delete({{ $source->id }})" wire:confirm="Delete this source type?">Delete</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="gr-muted">No source types yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$sources" />

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head">
                    <strong>{{ $editingId ? 'Edit source type' : 'New source type' }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    <div>
                        <label class="gr-label">Name</label>
                        <input class="gr-input" wire:model="form.name" placeholder="e.g. Referral">
                        @error('name')<div class="gr-error">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="gr-label">Sort order</label>
                        <input class="gr-input" type="number" wire:model="form.sort_order" min="0">
                        @error('sort_order')<div class="gr-error">{{ $message }}</div>@enderror
                    </div>
                    <label class="gr-row gr-muted" style="font-size:12px;cursor:pointer">
                        <input type="checkbox" wire:model="form.is_active" style="accent-color:var(--green)">
                        Active (shown in Meet new dropdown)
                    </label>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save">Save</button>
                </div>
            </div>
        </div>
    @endif
</div>

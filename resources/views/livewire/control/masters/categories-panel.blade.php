<div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <x-data-table-toolbar :search="$search" :per-page="$perPage">
        @can('create', App\Models\Category::class)
            <button type="button" class="gr-btn primary" wire:click="openCreate">Add category</button>
        @endcan
    </x-data-table-toolbar>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('name')">Name</th>
                    <th class="gr-sortable" wire:click="sortBy('code_prefix')">Prefix</th>
                    <th>Parent</th>
                    <th class="gr-sortable" wire:click="sortBy('products_count')">Products</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td style="font-weight:600">
                            @if ($category->parent_id)
                                <span class="gr-quiet">↳ </span>
                            @endif
                            {{ $category->name }}
                        </td>
                        <td class="gr-mono">{{ $category->code_prefix }}</td>
                        <td class="gr-muted">{{ $category->parent?->name ?? '—' }}</td>
                        <td class="gr-mono">{{ $category->products_count }}</td>
                        <td>
                            <span class="gr-pill {{ $category->is_active ? '' : 'danger' }}">{{ $category->is_active ? 'Active' : 'Inactive' }}</span>
                        </td>
                        <td>
                            <div class="gr-row" style="justify-content:flex-end">
                                @can('create', App\Models\Category::class)
                                    @if (! $category->parent_id)
                                        <button type="button" class="gr-btn" wire:click="openCreate({{ $category->id }})">Child</button>
                                    @endif
                                @endcan
                                @can('update', $category)
                                    <button type="button" class="gr-btn" wire:click="openEdit({{ $category->id }})">Edit</button>
                                @endcan
                                @can('delete', $category)
                                    <button type="button" class="gr-btn danger" wire:click="delete({{ $category->id }})" wire:confirm="Deactivate this category?">Deactivate</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="gr-muted">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$categories" />

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head">
                    <strong>{{ $editingId ? 'Edit category' : 'New category' }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    <div>
                        <label class="gr-label">Name</label>
                        <input class="gr-input" wire:model="form.name">
                        @error('name') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">Code prefix</label>
                        <input class="gr-input" wire:model="form.code_prefix">
                        @error('code_prefix') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">Parent</label>
                        <select class="gr-input" wire:model="form.parent_id">
                            <option value="">— Top level —</option>
                            @foreach ($parents as $parent)
                                <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="gr-label">Default unit</label>
                        <select class="gr-input" wire:model="form.default_uom_id">
                            <option value="">—</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="gr-label">Sort order</label>
                        <input class="gr-input" type="number" wire:model="form.sort_order">
                    </div>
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

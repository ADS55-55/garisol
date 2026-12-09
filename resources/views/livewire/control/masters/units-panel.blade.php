<div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <x-data-table-toolbar :search="$search" :per-page="$perPage">
        @can('create', App\Models\UnitOfMeasure::class)
            <button type="button" class="gr-btn primary" wire:click="openCreate">New UoM</button>
        @endcan
    </x-data-table-toolbar>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('code')">Unit</th>
                    <th>Base unit</th>
                    <th>Conversion</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($units as $unit)
                    <tr>
                        <td><span class="gr-mono">{{ $unit->code }}</span> {{ $unit->name }}</td>
                        <td>{{ $unit->baseUnit?->code ?? 'Base' }}</td>
                        <td class="gr-mono">
                            @if ($unit->baseUnit)
                                1 {{ $unit->code }} = {{ rtrim(rtrim(number_format((float) $unit->base_factor, 3, '.', ''), '0'), '.') }} {{ $unit->baseUnit->code }}
                            @else
                                Base
                            @endif
                        </td>
                        <td><span class="gr-pill {{ $unit->is_active ? '' : 'danger' }}">{{ $unit->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td>
                            <div class="gr-row" style="justify-content:flex-end">
                                @can('update', $unit)
                                    <button type="button" class="gr-btn" wire:click="openEdit({{ $unit->id }})">Edit</button>
                                @endcan
                                @can('delete', $unit)
                                    @if ($unit->is_active)
                                        <button type="button" class="gr-btn danger" wire:click="delete({{ $unit->id }})" wire:confirm="Deactivate this unit? It stays on file.">Deactivate</button>
                                    @endif
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="gr-muted">No units yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$units" />

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head">
                    <strong>{{ $editingId ? 'Edit UoM' : 'New UoM' }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    <div><label class="gr-label">Code</label><input class="gr-input" wire:model="form.code">@error('code') <div class="gr-error">{{ $message }}</div> @enderror</div>
                    <div><label class="gr-label">Name</label><input class="gr-input" wire:model="form.name">@error('name') <div class="gr-error">{{ $message }}</div> @enderror</div>
                    <div>
                        <label class="gr-label">Base unit</label>
                        <select class="gr-input" wire:model="form.base_unit_id">
                            <option value="">This unit is a base</option>
                            @foreach ($bases as $base)
                                <option value="{{ $base->id }}">{{ $base->code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label class="gr-label">Conversion factor to base</label><input class="gr-input" type="number" step="0.000001" wire:model="form.base_factor">@error('base_factor') <div class="gr-error">{{ $message }}</div> @enderror</div>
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

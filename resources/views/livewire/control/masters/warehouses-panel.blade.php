<div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <x-data-table-toolbar :search="$search" :per-page="$perPage">
        @can('create', App\Models\Warehouse::class)
            <button type="button" class="gr-btn" wire:click="openCreateLocation">Add location</button>
            <button type="button" class="gr-btn primary" wire:click="openCreateWarehouse">Add warehouse</button>
        @endcan
    </x-data-table-toolbar>

    @forelse ($warehouses as $warehouse)
        <div class="gr-card" style="margin-bottom:14px" wire:key="wh-{{ $warehouse->id }}">
            <div class="gr-between" style="margin-bottom:12px">
                <div>
                    <div style="font-weight:700">{{ $warehouse->name }}</div>
                    <div class="gr-muted" style="font-size:12px">{{ $warehouse->address }}</div>
                </div>
                <div class="gr-row">
                    @can('create', App\Models\StorageLocation::class)
                        <button type="button" class="gr-btn" wire:click="openCreateLocation({{ $warehouse->id }})">Location</button>
                    @endcan
                    @can('update', $warehouse)
                        <button type="button" class="gr-btn" wire:click="openEditWarehouse({{ $warehouse->id }})">Edit</button>
                    @endcan
                    @can('delete', $warehouse)
                        <button type="button" class="gr-btn danger" wire:click="deleteWarehouse({{ $warehouse->id }})" wire:confirm="Deactivate this warehouse?">Deactivate</button>
                    @endcan
                </div>
            </div>
            <div class="gr-table-wrap">
                <table class="gr-table">
                    <thead>
                        <tr>
                            <th>Zone</th>
                            <th>Bin</th>
                            <th>Hazard</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($warehouse->locations as $location)
                            <tr>
                                <td>{{ $location->zone }}</td>
                                <td class="gr-mono">{{ $location->bin_code }}</td>
                                <td>
                                    @if (($location->hazard_class?->value ?? 'NONE') === 'NONE')
                                        <span class="gr-pill">NONE</span>
                                    @else
                                        <span class="gr-pill warn">{{ $location->hazard_class?->value }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="gr-row" style="justify-content:flex-end">
                                        @can('update', $location)
                                            <button type="button" class="gr-btn" wire:click="openEditLocation({{ $location->id }})">Edit</button>
                                        @endcan
                                        @can('delete', $location)
                                            <button type="button" class="gr-btn danger" wire:click="deleteLocation({{ $location->id }})" wire:confirm="Deactivate this location?">Deactivate</button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="gr-muted">No locations.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <p class="gr-muted">No warehouses yet.</p>
    @endforelse

    <x-data-table-pagination :paginator="$warehouses" />

    @if ($showWarehouseModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showWarehouseModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head">
                    <strong>{{ $editingWarehouseId ? 'Edit warehouse' : 'New warehouse' }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showWarehouseModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    <div><label class="gr-label">Name</label><input class="gr-input" wire:model="warehouseForm.name">@error('name') <div class="gr-error">{{ $message }}</div> @enderror</div>
                    <div><label class="gr-label">Code</label><input class="gr-input" wire:model="warehouseForm.code"></div>
                    <div><label class="gr-label">Address</label><textarea class="gr-input" wire:model="warehouseForm.address"></textarea>@error('address') <div class="gr-error">{{ $message }}</div> @enderror</div>
                    <label class="gr-row"><input type="checkbox" class="gr-check" wire:model="warehouseForm.is_active"> Active</label>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showWarehouseModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="saveWarehouse">Save</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showLocationModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showLocationModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head">
                    <strong>{{ $editingLocationId ? 'Edit location' : 'New location' }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showLocationModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    <div>
                        <label class="gr-label">Warehouse</label>
                        <select class="gr-input" wire:model="locationForm.warehouse_id">
                            <option value="">Select…</option>
                            @foreach ($allWarehouses as $wh)
                                <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                            @endforeach
                        </select>
                        @error('warehouse_id') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div><label class="gr-label">Zone</label><input class="gr-input" wire:model="locationForm.zone"></div>
                        <div><label class="gr-label">Bin code</label><input class="gr-input" wire:model="locationForm.bin_code"></div>
                    </div>
                    <div><label class="gr-label">Purpose</label><input class="gr-input" wire:model="locationForm.purpose"></div>
                    <div><label class="gr-label">Capacity notes</label><input class="gr-input" wire:model="locationForm.capacity_notes"></div>
                    <label class="gr-row"><input type="checkbox" class="gr-check" wire:model="locationForm.is_active"> Active</label>
                    <div>
                        <label class="gr-label">Hazard class</label>
                        <select class="gr-input" wire:model="locationForm.hazard_class">
                            @foreach ($hazards as $hazard)
                                <option value="{{ $hazard->value }}">{{ $hazard->value }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showLocationModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="saveLocation">Save</button>
                </div>
            </div>
        </div>
    @endif
</div>

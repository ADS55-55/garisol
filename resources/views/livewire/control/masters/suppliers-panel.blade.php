<div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <x-data-table-toolbar :search="$search" :per-page="$perPage">
        @can('create', App\Models\Supplier::class)
            <button type="button" class="gr-btn primary" wire:click="openCreate">New supplier</button>
        @endcan
    </x-data-table-toolbar>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('name')">Name</th>
                    <th class="gr-sortable" wire:click="sortBy('gstin')">GSTIN</th>
                    <th>Contact</th>
                    <th>Terms</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($suppliers as $supplier)
                    <tr>
                        <td style="font-weight:600">{{ $supplier->name }}</td>
                        <td class="gr-mono">{{ $supplier->gstin ?: '—' }}</td>
                        <td>
                            <div>{{ $supplier->contact_name ?: '—' }}</div>
                            <div class="gr-quiet" style="font-size:11px">{{ $supplier->phone }}</div>
                        </td>
                        <td class="gr-muted">{{ $supplier->payment_terms ?: '—' }}</td>
                        <td><span class="gr-pill {{ $supplier->is_active ? '' : 'danger' }}">{{ $supplier->is_active ? 'Active' : 'Off' }}</span></td>
                        <td>
                            <div class="gr-row" style="justify-content:flex-end">
                                @can('update', $supplier)
                                    <button type="button" class="gr-btn" wire:click="openEdit({{ $supplier->id }})">Edit</button>
                                @endcan
                                @can('delete', $supplier)
                                    <button type="button" class="gr-btn danger" wire:click="delete({{ $supplier->id }})" wire:confirm="Deactivate this supplier?">Deactivate</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="gr-muted">No suppliers.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$suppliers" />

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head">
                    <strong>{{ $editingId ? 'Edit supplier' : 'New supplier' }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    <div><label class="gr-label">Code</label><input class="gr-input" value="{{ $form['code'] ?: 'Assigned on save' }}" readonly></div>
                    <div><label class="gr-label">Name</label><input class="gr-input" wire:model="form.name">@error('name') <div class="gr-error">{{ $message }}</div> @enderror</div>
                    <div>
                        <label class="gr-label">Type</label>
                        <select class="gr-input" wire:model="form.type">
                            @foreach ($types as $type)<option value="{{ $type->value }}">{{ $type->label() }}</option>@endforeach
                        </select>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div><label class="gr-label">GSTIN</label><input class="gr-input" wire:model="form.gstin"></div>
                        <div><label class="gr-label">PAN</label><input class="gr-input" wire:model="form.pan"></div>
                    </div>
                    <div><label class="gr-label">Registered address</label><textarea class="gr-input" wire:model="form.address"></textarea></div>
                    <div><label class="gr-label">Delivery address</label><textarea class="gr-input" wire:model="form.delivery_address"></textarea></div>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
                        <div><label class="gr-label">Contact</label><input class="gr-input" wire:model="form.contact_name"></div>
                        <div><label class="gr-label">Phone</label><input class="gr-input" wire:model="form.phone"></div>
                        <div><label class="gr-label">Email</label><input class="gr-input" wire:model="form.email"></div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div>
                            <label class="gr-label">Payment terms</label>
                            <select class="gr-input" wire:model="form.payment_term_id">
                                <option value="">—</option>
                                @foreach ($terms as $term)<option value="{{ $term->id }}">{{ $term->label }}</option>@endforeach
                            </select>
                        </div>
                        <div><label class="gr-label">Goods category</label><input class="gr-input" wire:model="form.goods_category"></div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
                        <div><label class="gr-label">Bank</label><input class="gr-input" wire:model="form.bank_name"></div>
                        <div><label class="gr-label">Account</label><input class="gr-input" wire:model="form.account_no"></div>
                        <div><label class="gr-label">IFSC</label><input class="gr-input" wire:model="form.ifsc"></div>
                    </div>
                    <div><label class="gr-label">Performance notes</label><textarea class="gr-input" wire:model="form.performance_notes"></textarea></div>
                    <div>
                        <label class="gr-label">Document</label>
                        <input class="gr-input" wire:model="documentLabel" placeholder="Label">
                        <input class="gr-input" type="file" wire:model="document" style="margin-top:8px">
                        @foreach ($documents as $doc)
                            <div style="margin-top:6px"><a href="{{ route('control.documents.download', $doc) }}">{{ $doc->label }}</a></div>
                        @endforeach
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

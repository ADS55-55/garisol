<div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <x-data-table-toolbar :search="$search" :per-page="$perPage">
        @can('create', App\Models\PaymentTerm::class)
            <button type="button" class="gr-btn primary" wire:click="openCreate">New term</button>
        @endcan
    </x-data-table-toolbar>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('label')">Label</th>
                    <th class="gr-sortable" wire:click="sortBy('credit_days')">Credit days</th>
                    <th class="gr-sortable" wire:click="sortBy('advance_pct')">Advance %</th>
                    <th>Description</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($terms as $term)
                    <tr>
                        <td style="font-weight:600">{{ $term->label }}</td>
                        <td class="gr-mono">{{ $term->credit_days }}</td>
                        <td class="gr-mono">{{ $term->advance_pct }}</td>
                        <td class="gr-muted">{{ $term->description ?: '—' }}</td>
                        <td>
                            <div class="gr-row" style="justify-content:flex-end">
                                @can('update', $term)
                                    <button type="button" class="gr-btn" wire:click="openEdit({{ $term->id }})">Edit</button>
                                @endcan
                                @can('delete', $term)
                                    <button type="button" class="gr-btn danger" wire:click="delete({{ $term->id }})" wire:confirm="Deactivate this payment term?">Deactivate</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="gr-muted">No payment terms.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$terms" />

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head">
                    <strong>{{ $editingId ? 'Edit term' : 'New term' }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    <div><label class="gr-label">Label</label><input class="gr-input" wire:model="form.label">@error('label') <div class="gr-error">{{ $message }}</div> @enderror</div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div><label class="gr-label">Credit days</label><input class="gr-input" type="number" wire:model="form.credit_days"></div>
                        <div><label class="gr-label">Advance %</label><input class="gr-input" type="number" step="0.01" wire:model="form.advance_pct"></div>
                    </div>
                    <div>
                        <label class="gr-label">Balance rule</label>
                        <select class="gr-input" wire:model="form.balance_rule">
                            <option value="none">None</option>
                            <option value="on_delivery">On delivery</option>
                            <option value="fixed_days">Fixed days</option>
                        </select>
                    </div>
                    <label class="gr-row"><input type="checkbox" class="gr-check" wire:model="form.is_default"> Default term</label>
                    <div><label class="gr-label">Description</label><textarea class="gr-input" wire:model="form.description"></textarea></div>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save">Save</button>
                </div>
            </div>
        </div>
    @endif
</div>

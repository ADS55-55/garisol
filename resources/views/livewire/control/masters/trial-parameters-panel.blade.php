<div>
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif
    <x-data-table-toolbar :search="$search" :per-page="$perPage">
        <button type="button" class="gr-btn primary" wire:click="openCreate">Add</button>
    </x-data-table-toolbar>
    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead><tr><th>Parameter</th><th>Applies to</th><th>Scoring</th><th>Weight</th><th>Pass mark</th><th></th></tr></thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td style="font-weight:600">{{ $row->name }}</td>
                        <td>{{ $row->category?->name ?? 'All' }}</td>
                        <td>{{ $row->scoring_type?->label() }}</td>
                        <td>{{ $row->weight_percent !== null ? $row->weight_percent.'%' : '—' }}</td>
                        <td>{{ $row->pass_mark ?: '—' }}</td>
                        <td><button type="button" class="gr-btn" wire:click="openEdit({{ $row->id }})">Edit</button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="gr-muted">No parameters yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$rows" />
    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head"><strong>{{ $editingId ? 'Edit parameter' : 'New parameter' }}</strong><button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button></div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    <div><label class="gr-label">Name</label><input class="gr-input" wire:model="form.name"></div>
                    <div>
                        <label class="gr-label">Applies to category</label>
                        <select class="gr-input" wire:model="form.category_id">
                            <option value="">All</option>
                            @foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="gr-label">Scoring type</label>
                        <select class="gr-input" wire:model="form.scoring_type">
                            @foreach ($types as $type)<option value="{{ $type->value }}">{{ $type->label() }}</option>@endforeach
                        </select>
                    </div>
                    <div><label class="gr-label">Weight %</label><input class="gr-input" type="number" step="0.01" wire:model="form.weight_percent"></div>
                    <div><label class="gr-label">Pass mark</label><input class="gr-input" wire:model="form.pass_mark"></div>
                    <label class="gr-row"><input type="checkbox" class="gr-check" wire:model="form.is_mandatory"> Mandatory</label>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save">Save</button>
                </div>
            </div>
        </div>
    @endif
</div>

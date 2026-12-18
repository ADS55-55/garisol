<div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="leads-kpi-grid cust-kpi-grid">
        @foreach ($statuses as $statusOption)
            @php
                $active = $activeStatus === $statusOption['key'];
                $statusUrl = $statusOption['key'] === 'active'
                    ? route('control.entities')
                    : route('control.entities', ['status' => $statusOption['key']]);
            @endphp
            <a
                href="{{ $statusUrl }}"
                class="leads-kpi {{ $active ? 'is-active' : '' }} tone-{{ $statusOption['tone'] }}"
                wire:navigate
            >
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">{{ $statusOption['label'] }}</span>
                    <span class="leads-kpi-icon"><i data-lucide="{{ $statusOption['icon'] }}"></i></span>
                </div>
                <div class="leads-kpi-value">{{ number_format($counts[$statusOption['key']] ?? 0) }}</div>
                <div class="leads-kpi-foot">
                    {{ $active ? 'Showing now' : $statusOption['foot'] }}
                </div>
            </a>
        @endforeach
    </div>

    <div class="iv-list-bar">
        <div>
            @can('create', App\Models\Supplier::class)
                <button type="button" class="gr-btn primary sm" wire:click="openCreate">
                    <i data-lucide="plus"></i> Add vendor
                </button>
            @endcan
        </div>
        <div></div>
        <div class="leads-search-wrap" style="justify-self:end">
            <i data-lucide="search"></i>
            <input
                type="search"
                class="leads-search"
                placeholder="Search code, name, GSTIN…"
                wire:model.live.debounce.300ms="search"
            >
        </div>
    </div>

    <div class="gr-table-wrap cust-table-wrap">
        <table class="gr-table cust-table">
            <thead>
                <tr>
                    <th class="gr-sortable" wire:click="sortBy('code')">Code</th>
                    <th class="gr-sortable" wire:click="sortBy('name')">Name</th>
                    <th>Type</th>
                    <th>Payment term</th>
                    <th class="gr-sortable" wire:click="sortBy('gstin')">GSTIN</th>
                    <th>Contact</th>
                    <th class="gr-sortable" wire:click="sortBy('is_active')">Status</th>
                    <th>Last inward</th>
                    <th class="cust-actions-col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($suppliers as $supplier)
                    <tr wire:key="vendor-{{ $supplier->id }}" class="cust-row">
                        <td class="gr-mono"><span class="cust-code">{{ $supplier->code ?: '—' }}</span></td>
                        <td><span class="cust-name">{{ $supplier->name }}</span></td>
                        <td>{{ $supplier->type?->label() ?? 'Vendor' }}</td>
                        <td>{{ $supplier->paymentTerm?->label ?: ($supplier->payment_terms ?: '—') }}</td>
                        <td class="gr-mono">{{ $supplier->gstin ?: '—' }}</td>
                        <td>
                            {{ $supplier->contact_name ?: '—' }}
                            @if ($supplier->phone)
                                <div class="gr-quiet">{{ $supplier->phone }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="cust-status tone-{{ $supplier->is_active ? 'active' : 'hold' }}">
                                {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="gr-muted">
                            {{ $supplier->last_inward_at ? \Illuminate\Support\Carbon::parse($supplier->last_inward_at)->timezone('Asia/Kolkata')->format('d M Y') : '—' }}
                        </td>
                        <td class="cust-actions-col">
                            <div class="cust-actions">
                                @can('update', $supplier)
                                    <a href="{{ route('control.entities.show', $supplier) }}" class="gr-btn sm" wire:navigate>Details</a>
                                    <button type="button" class="gr-btn sm" wire:click="openEdit({{ $supplier->id }})">Edit</button>
                                @endcan
                                @can('delete', $supplier)
                                    @if ($supplier->is_active)
                                        <button type="button" class="gr-btn sm" wire:click="delete({{ $supplier->id }})" wire:confirm="Deactivate this vendor?">Deactivate</button>
                                    @endif
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="cust-empty">
                            No vendors
                            @if ($activeStatus !== 'all')
                                for {{ strtolower($statuses[array_search($activeStatus, array_column($statuses, 'key'))]['label'] ?? $activeStatus) }}
                            @endif
                            @if ($search !== '')
                                matching “{{ $search }}”
                            @endif.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($suppliers->total() > 0)
        <div class="gr-pagination">
            <div>Showing {{ $suppliers->firstItem() }}–{{ $suppliers->lastItem() }} of {{ $suppliers->total() }}</div>
            <div class="cust-pager">
                <button type="button" class="gr-btn sm" wire:click="previousPage" @disabled($suppliers->onFirstPage())>Previous</button>
                <span>Page {{ $suppliers->currentPage() }} of {{ $suppliers->lastPage() }}</span>
                <button type="button" class="gr-btn sm" wire:click="nextPage" @disabled(! $suppliers->hasMorePages())>Next</button>
            </div>
        </div>
    @endif

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head">
                    <strong>{{ $editingId ? 'Edit vendor' : 'New vendor' }}</strong>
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

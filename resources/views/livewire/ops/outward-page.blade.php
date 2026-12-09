<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Outward / Issue</h1>
            <p class="gr-subheading">All stock going out. Dispatch deducts automatically. A manual issue needs a reason.</p>
        </div>
        @can('inventory.create')
            <button type="button" class="gr-btn primary" wire:click="$set('showForm', true)"><i data-lucide="plus"></i> New issue</button>
        @endcan
    </div>
    <x-inv-links
        :uses="['Current stock (FEFO)', 'CRM Customers & Leads', 'Users (salesperson)']"
        :feeds="['Samples & Trials', 'Returns', 'CMD Inventory view', 'RPT Sample issue']"
    />
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="inv-kpis" style="grid-template-columns:repeat(3,1fr)">
        <div class="gr-card inv-kpi">
            <div class="gr-kpi-label">Sample issues · this month</div>
            <div class="gr-kpi-value">{{ $sampleCount }}</div>
            <div class="gr-quiet">{{ rtrim(rtrim(number_format($sampleQty, 3, '.', ''), '0'), '.') }} · {{ format_inr($sampleValue) }}</div>
        </div>
        <div class="gr-card inv-kpi">
            <div class="gr-kpi-label">Internal use · this month</div>
            <div class="gr-kpi-value">{{ $internalCount }}</div>
            <div class="gr-quiet">{{ rtrim(rtrim(number_format($internalQty, 3, '.', ''), '0'), '.') }}</div>
        </div>
        <div class="gr-card inv-kpi">
            <div class="gr-kpi-label">Dispatched · this month</div>
            <div class="gr-kpi-value">{{ rtrim(rtrim(number_format($dispatchedQty, 3, '.', ''), '0'), '.') }}</div>
            <div class="gr-quiet">Auto from OPS</div>
        </div>
    </div>

    <div class="inv-toolbar">
        <input class="gr-input" style="max-width:260px" placeholder="Search issue, product, batch…" wire:model.live.debounce.300ms="search">
        <div class="inv-seg">
            <button type="button" class="{{ $tab === 'all' ? 'on' : '' }}" wire:click="setTab('all')">All</button>
            <button type="button" class="{{ in_array($tab, ['auto', 'dispatch']) ? 'on' : '' }}" wire:click="setTab('dispatch')">Dispatch</button>
            <button type="button" class="{{ $tab === 'sample' ? 'on' : '' }}" wire:click="setTab('sample')">Sample</button>
            <button type="button" class="{{ $tab === 'internal' ? 'on' : '' }}" wire:click="setTab('internal')">Internal</button>
        </div>
    </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>When</th>
                    <th>Type</th>
                    <th>Product · batch</th>
                    <th class="num">Qty</th>
                    <th>To</th>
                    <th>Reason</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($movements as $row)
                    <tr wire:key="out-{{ $row->id }}">
                        <td>{{ $row->created_at?->timezone('Asia/Kolkata')->format('d M Y') }}</td>
                        <td><span class="gr-pill {{ $row->type?->value === 'SAMPLE_ISSUE' ? 'info' : '' }}">{{ str_replace('_', ' ', $row->type?->value ?? '') }}</span></td>
                        <td><b>{{ $row->product?->name }}</b><div class="gr-mono">{{ $row->batch?->batch_no }}</div></td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) $row->qty, 3, '.', ''), '0'), '.') }}</td>
                        <td>{{ $row->refEntity?->name ?: '—' }}</td>
                        <td class="gr-muted">{{ $row->note ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="gr-muted">No outward movements yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$movements" />

    @if ($showForm || $errors->isNotEmpty())
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;max-height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <strong style="font-size:18px">New issue</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('showForm', false)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body" style="min-height:0">
                <div class="inv-form">
                    <div>
                        <label class="gr-label">Type</label>
                        <select class="gr-input" wire:model.live="form.type">
                            <option value="SAMPLE_ISSUE">Sample</option>
                            <option value="INTERNAL_ISSUE">Internal consumption</option>
                        </select>
                    </div>
                    <div>
                        <label class="gr-label">Product</label>
                        <select class="gr-input" wire:model.live="form.product_id">
                            <option value="">Select…</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}">{{ $product->item_code }} — {{ $product->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="s2">
                        <label class="gr-label">Batch (FEFO suggested)</label>
                        <select class="gr-input" wire:model="form.batch_id">
                            <option value="">Select…</option>
                            @foreach ($batches as $batch)
                                <option value="{{ $batch->id }}">{{ $batch->batch_no }} · {{ $batch->qty_available }} avail · exp {{ $batch->expiry_date?->format('d M Y') ?? '—' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="gr-label">Quantity</label>
                        <input class="gr-input" type="number" step="0.001" wire:model="form.qty">
                    </div>
                    <div>
                        <label class="gr-label">Customer</label>
                        <select class="gr-input" wire:model="form.customer_id">
                            <option value="">—</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="s2">
                        <label class="gr-label">Reason (required)</label>
                        <input class="gr-input" wire:model="form.reason">
                        @error('reason') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    @if (($form['type'] ?? '') === 'SAMPLE_ISSUE')
                        <label class="gr-row" style="font-size:13px"><input type="checkbox" class="gr-check" wire:model="createSample"> Create sample record</label>
                    @endif
                </div>
                <p class="gr-quiet" style="margin-top:12px">Quarantine, hold, and expired batches are not offered. A sample issue can open a card on Samples & Trials.</p>
            </div>
            <div class="inv-drawer-foot">
                <button type="button" class="gr-btn" wire:click="$set('showForm', false)">Cancel</button>
                <button type="button" class="gr-btn primary" wire:click="save">Issue stock</button>
            </div>
        </aside>
    @endif
</section>

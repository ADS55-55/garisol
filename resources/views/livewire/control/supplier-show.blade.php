<section class="gr-content c360-page">
    <div class="c360-hero">
        <div>
            <div class="c360-hero-top">
                <span class="c360-code">{{ $supplier->code ?: 'VENDOR' }}</span>
                <span class="cust-status tone-{{ $supplier->is_active ? 'active' : 'hold' }}">{{ $supplier->is_active ? 'Active' : 'Inactive' }}</span>
                <span class="cust-status tone-all">{{ $supplier->type?->label() ?? 'Vendor' }}</span>
            </div>
            <h1 class="c360-hero-title">{{ $supplier->name }}</h1>
            <div class="c360-chip-row">
                <div class="c360-chip">
                    <span>Goods</span>
                    <strong>{{ $supplier->goods_category ?: '—' }}</strong>
                </div>
                <div class="c360-chip">
                    <span>GSTIN</span>
                    <strong class="mono">{{ $supplier->gstin ?: 'Not on file' }}</strong>
                </div>
                <div class="c360-chip">
                    <span>PAN</span>
                    <strong class="mono">{{ $supplier->pan ?: '—' }}</strong>
                </div>
                <div class="c360-chip">
                    <span>Contact</span>
                    <strong>{{ $supplier->contact_name ?: '—' }}{{ $supplier->phone ? ' · '.$supplier->phone : '' }}</strong>
                </div>
                <div class="c360-chip">
                    <span>Terms</span>
                    <strong>{{ $supplier->paymentTerm?->label ?: ($supplier->payment_terms ?: '—') }}</strong>
                </div>
            </div>
        </div>
        <div class="c360-actions">
            <a href="{{ route('control.entities') }}" class="gr-btn" wire:navigate>All suppliers</a>
            @can('create', App\Models\Grn::class)
                <a href="{{ route('inv.inward', ['view' => 'form']) }}" class="gr-btn">New inward</a>
            @endcan
        </div>
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="gr-tabs c360-tabs" style="flex-wrap:wrap">
        @foreach ($tabs as $key => $label)
            <button type="button" class="gr-tab {{ $tab === $key ? 'active' : '' }}" wire:click="setTab('{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>

    @if ($tab === 'overview')
        <div class="c360-kpi-grid">
            <div class="c360-kpi">
                <div class="c360-kpi-label">Received value</div>
                <div class="c360-kpi-value">{{ format_inr($received) }}</div>
                <div class="c360-kpi-foot">Accepted quantity {{ rtrim(rtrim(number_format($acceptedQty, 3, '.', ''), '0'), '.') }}</div>
                <div class="c360-kpi-spark">
                    <x-chart
                        :id="'sup-spark-in-'.$supplier->id"
                        type="line"
                        :labels="$labels"
                        :datasets="[[
                            'label' => 'Received',
                            'data' => $inward,
                            'borderColor' => '#d9922b',
                            'backgroundColor' => 'transparent',
                            'borderWidth' => 1.4,
                        ]]"
                        :height="34"
                    />
                </div>
            </div>
            <div class="c360-kpi">
                <div class="c360-kpi-label">Receipts</div>
                <div class="c360-kpi-value is-ok">{{ number_format($grns->count()) }}</div>
                <div class="c360-kpi-foot">Last inward {{ $lastInward ? $lastInward->timezone('Asia/Kolkata')->format('d M Y') : '—' }}</div>
            </div>
            <div class="c360-kpi">
                <div class="c360-kpi-label">Inward · 6 months</div>
                <div class="c360-kpi-value">{{ format_inr(array_sum($inward)) }}</div>
                <div class="c360-kpi-foot">{{ $prices->count() }} materials received</div>
                <div class="c360-kpi-spark">
                    <x-chart
                        :id="'sup-spark-bar-'.$supplier->id"
                        type="bar"
                        :labels="$labels"
                        :datasets="[[
                            'label' => 'Received',
                            'data' => $inward,
                            'borderColor' => '#1f7a4c',
                            'backgroundColor' => 'rgba(31,122,76,.45)',
                            'borderWidth' => 0,
                            'borderRadius' => 3,
                        ]]"
                        :height="34"
                    />
                </div>
            </div>
            <div class="c360-kpi">
                <div class="c360-kpi-label">Rejected qty</div>
                <div class="c360-kpi-value {{ $rejectedQty > 0 ? 'is-due' : '' }}">{{ rtrim(rtrim(number_format($rejectedQty, 3, '.', ''), '0'), '.') }}</div>
                <div class="c360-kpi-foot">Across every receipt from this vendor</div>
            </div>
        </div>

        <div class="c360-analytics">
            <div class="c360-panel">
                <div class="c360-panel-head">
                    <div>
                        <h2 class="c360-panel-title">Inward value</h2>
                        <p class="c360-panel-sub">Last 6 months · accepted quantity at the receipt rate</p>
                    </div>
                </div>
                <x-chart
                    :id="'sup-trend-'.$supplier->id"
                    type="line"
                    :labels="$labels"
                    :show-legend="true"
                    :show-y="true"
                    :height="240"
                    :datasets="[[
                        'label' => 'Received',
                        'data' => $inward,
                        'borderColor' => '#1f7a4c',
                        'backgroundColor' => 'transparent',
                        'borderWidth' => 2,
                    ]]"
                />
            </div>
            <div class="c360-panel">
                <div class="c360-panel-head">
                    <div>
                        <h2 class="c360-panel-title">Recent inwards</h2>
                        <p class="c360-panel-sub">Latest receipts from this vendor</p>
                    </div>
                    <button type="button" class="gr-btn" style="height:30px;font-size:12px" wire:click="setTab('inwards')">View all</button>
                </div>
                <div class="gr-table-wrap" style="border:0;border-radius:0">
                    <table class="gr-table">
                        <thead>
                            <tr>
                                <th>GRN</th>
                                <th>Date</th>
                                <th>Invoice</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($grns->take(6) as $grn)
                                @php $value = $grn->lines->sum(fn ($line) => (float) $line->qty_accepted * (float) $line->rate); @endphp
                                <tr>
                                    <td class="gr-mono">{{ $grn->grn_number }}</td>
                                    <td>{{ $grn->created_at?->timezone('Asia/Kolkata')->format('d M Y') }}</td>
                                    <td>{{ $grn->supplier_invoice_no ?: '—' }}</td>
                                    <td class="gr-mono">{{ format_inr($value) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="c360-empty">No inwards yet from this vendor.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    @if ($tab === 'profile')
        <div class="gr-grid-2-1">
            <div class="gr-card" style="display:grid;gap:10px">
                <div class="gr-kpi-label">Profile</div>
                <div><span class="gr-quiet">Registered address</span><div>{{ $supplier->address ?: '—' }}</div></div>
                <div><span class="gr-quiet">Delivery address</span><div>{{ $supplier->delivery_address ?: '—' }}</div></div>
                <div class="gr-row" style="flex-wrap:wrap">
                    <div><span class="gr-quiet">Contact</span><div>{{ $supplier->contact_name ?: '—' }}</div></div>
                    <div><span class="gr-quiet">Phone</span><div>{{ $supplier->phone ?: '—' }}</div></div>
                    <div><span class="gr-quiet">Email</span><div>{{ $supplier->email ?: '—' }}</div></div>
                </div>
            </div>
            <div class="gr-card">
                <div class="gr-kpi-label">Bank</div>
                <div style="margin-top:10px;font-size:13px">
                    <div>{{ $supplier->bank_details['bank_name'] ?? '—' }}</div>
                    <div class="gr-mono">{{ $supplier->bank_details['account_no'] ?? '' }}</div>
                    <div class="gr-muted">{{ $supplier->bank_details['ifsc'] ?? '' }}</div>
                </div>
            </div>
        </div>
    @endif

    @if ($tab === 'commercial')
        <div class="gr-card">
            <div class="gr-kpi-label" style="margin-bottom:14px">Commercial terms</div>
            <div class="gr-grid-3">
                <div><div class="gr-kpi-label">Payment term</div><div class="gr-kpi-value" style="font-size:22px">{{ $supplier->paymentTerm?->label ?: '—' }}</div></div>
                <div><div class="gr-kpi-label">Type</div><div class="gr-kpi-value" style="font-size:22px">{{ $supplier->type?->label() ?? '—' }}</div></div>
                <div><div class="gr-kpi-label">Goods</div><div class="gr-kpi-value" style="font-size:22px">{{ $supplier->goods_category ?: '—' }}</div></div>
            </div>
            @if ($supplier->performance_notes)
                <p class="gr-quiet" style="margin:16px 0 0">{{ $supplier->performance_notes }}</p>
            @endif
        </div>
    @endif

    @if ($tab === 'prices')
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Material</th>
                        <th class="num">Accepted qty</th>
                        <th class="num">Latest rate</th>
                        <th>Last receipt</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($prices as $row)
                        <tr>
                            <td class="gr-mono">{{ $row['code'] ?: '—' }}</td>
                            <td>{{ $row['name'] }}</td>
                            <td class="num">{{ rtrim(rtrim(number_format($row['qty'], 3, '.', ''), '0'), '.') }}</td>
                            <td class="num">{{ format_inr($row['rate']) }}</td>
                            <td>{{ $row['when'] ? \Illuminate\Support\Carbon::parse($row['when'])->timezone('Asia/Kolkata')->format('d M Y') : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="gr-muted">No materials received from this vendor yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($tab === 'inwards')
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>GRN</th>
                        <th>Date</th>
                        <th>PO</th>
                        <th>Invoice</th>
                        <th class="num">Lines</th>
                        <th class="num">Value</th>
                        <th>By</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($grns as $grn)
                        @php $value = $grn->lines->sum(fn ($line) => (float) $line->qty_accepted * (float) $line->rate); @endphp
                        <tr>
                            <td class="gr-mono">{{ $grn->grn_number }}</td>
                            <td>{{ $grn->created_at?->timezone('Asia/Kolkata')->format('d M Y') }}</td>
                            <td>{{ $grn->po_ref ?: '—' }}</td>
                            <td>{{ $grn->supplier_invoice_no ?: '—' }}</td>
                            <td class="num">{{ $grn->lines->count() }}</td>
                            <td class="num">{{ format_inr($value) }}</td>
                            <td>{{ $grn->enteredBy?->name ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="gr-muted">No inwards yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($tab === 'invoices')
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Date</th>
                        <th>GRN</th>
                        <th class="num">Value</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $grn)
                        @php $value = $grn->lines->sum(fn ($line) => (float) $line->qty_accepted * (float) $line->rate); @endphp
                        <tr>
                            <td class="gr-mono">{{ $grn->supplier_invoice_no }}</td>
                            <td>{{ $grn->supplier_invoice_date?->format('d M Y') ?: '—' }}</td>
                            <td class="gr-mono">{{ $grn->grn_number }}</td>
                            <td class="num">{{ format_inr($value) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="gr-muted">No supplier invoices on file.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($tab === 'ledger')
        @php
            $paid = collect($ledger)->sum('debit');
            $owed = collect($ledger)->sum('credit');
            $balance = $owed - $paid;
        @endphp
        <div class="c360-kpi-grid" style="margin-bottom:14px">
            <div class="c360-kpi">
                <div class="c360-kpi-label">Credit · we owe</div>
                <div class="c360-kpi-value">{{ format_inr($owed) }}</div>
                <div class="c360-kpi-foot">Goods received and supplier invoices</div>
            </div>
            <div class="c360-kpi">
                <div class="c360-kpi-label">Debit · we paid</div>
                <div class="c360-kpi-value is-ok">{{ format_inr($paid) }}</div>
                <div class="c360-kpi-foot">Payments made to this vendor</div>
            </div>
            <div class="c360-kpi">
                <div class="c360-kpi-label">Balance owed</div>
                <div class="c360-kpi-value {{ $balance > 0 ? 'is-due' : '' }}">{{ format_inr($balance) }}</div>
                <div class="c360-kpi-foot">Credit minus debit</div>
            </div>
        </div>
        <div class="gr-card" style="margin-bottom:14px">
            <div class="gr-kpi-label" style="margin-bottom:10px">Record a payment</div>
            <div class="gi-grid">
                <label>Date
                    <input class="gr-input" type="date" wire:model="paymentDate">
                    @error('paymentDate') <small class="gr-error">{{ $message }}</small> @enderror
                </label>
                <label>Amount
                    <input class="gr-input" type="number" step="0.01" min="0" wire:model="paymentAmount" placeholder="0.00">
                    @error('paymentAmount') <small class="gr-error">{{ $message }}</small> @enderror
                </label>
                <label>Reference
                    <input class="gr-input" wire:model="paymentReference" placeholder="UTR or cheque">
                </label>
                <label>Note
                    <input class="gr-input" wire:model="paymentNote" placeholder="Optional">
                </label>
            </div>
            <div style="margin-top:12px">
                <button type="button" class="gr-btn primary" wire:click="recordPayment">Save payment</button>
            </div>
        </div>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Reference</th>
                        <th class="num">Debit</th>
                        <th class="num">Credit</th>
                        <th class="num">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ledger as $row)
                        <tr>
                            <td class="gr-mono">{{ $row['date'] ? \Illuminate\Support\Carbon::parse($row['date'])->format('d M Y') : '—' }}</td>
                            <td><span class="gr-pill">{{ $row['type'] }}</span></td>
                            <td class="gr-mono" style="font-size:12px">{{ $row['ref'] }}</td>
                            <td class="num">{{ $row['debit'] > 0 ? format_inr($row['debit']) : '—' }}</td>
                            <td class="num">{{ $row['credit'] > 0 ? format_inr($row['credit']) : '—' }}</td>
                            <td class="num" style="font-weight:600">{{ format_inr($row['balance']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="gr-muted">No ledger activity yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($tab === 'documents')
        <div class="gr-grid-3">
            @forelse ($supplier->documents as $doc)
                <div class="gr-card">
                    <div class="gr-kpi-label">{{ $doc->label }}</div>
                    <a href="{{ route('control.documents.download', $doc) }}" class="gr-btn" style="margin-top:12px">Open file</a>
                    <div class="gr-quiet" style="font-size:11px;margin-top:8px">{{ $doc->original_name }}</div>
                </div>
            @empty
                <div class="gr-card"><p class="gr-muted" style="margin:0">No documents uploaded for this vendor.</p></div>
            @endforelse
        </div>
    @endif

    @if ($tab === 'audit')
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>User</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($audits as $log)
                        <tr>
                            <td class="gr-muted">{{ $log->created_at?->timezone('Asia/Kolkata')->format('d M Y H:i') }}</td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td><span class="gr-pill">{{ $log->action }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="gr-muted">No audit entries for this vendor.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</section>

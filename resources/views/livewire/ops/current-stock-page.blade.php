<section class="gr-content gi-page" x-data="{ all: false, open: {}, shut: {} }" x-on:keydown.escape.window="$wire.closeHistory()">
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="leads-kpi-grid inv-stock-kpis">
        <div class="leads-kpi tone-open">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Products</span>
                <span class="leads-kpi-icon"><i data-lucide="package"></i></span>
            </div>
            <div class="leads-kpi-value">{{ number_format($kpis['skus']) }}</div>
            <div class="leads-kpi-foot">With saleable stock</div>
        </div>
        <div class="leads-kpi tone-converted">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Saleable quantity</span>
                <span class="leads-kpi-icon"><i data-lucide="boxes"></i></span>
            </div>
            <div class="leads-kpi-value">{{ rtrim(rtrim(number_format($kpis['saleable_qty'], 3, '.', ''), '0'), '.') }}</div>
            <div class="leads-kpi-foot">{{ format_inr($kpis['value']) }} at cost</div>
        </div>
        <button type="button" class="leads-kpi tone-hold {{ $stock === 'low' ? 'is-active' : '' }}" wire:click="setStock('low')">
            <div class="leads-kpi-top">
                <span class="leads-kpi-label">Below reorder</span>
                <span class="leads-kpi-icon"><i data-lucide="triangle-alert"></i></span>
            </div>
            <div class="leads-kpi-value">{{ number_format($kpis['below']) }}</div>
            <div class="leads-kpi-foot">{{ $kpis['near'] }} near expiry</div>
        </button>
    </div>

    <div class="gi-panel">
        <div class="inv-stock-bar">
            <div class="leads-filter-row">
                @foreach (['all' => 'All', 'healthy' => 'Healthy', 'low' => 'Below reorder', 'out' => 'Out of stock'] as $key => $label)
                    <button type="button" class="leads-filter-btn {{ $stock === $key ? 'is-active' : '' }}" wire:click="setStock('{{ $key }}')">
                        {{ $label }} <strong>{{ $counts[$key] ?? 0 }}</strong>
                    </button>
                @endforeach
            </div>
            <div class="inv-stock-tools">
                <select class="gr-input" wire:model.live="filterGroup" aria-label="Chemical group">
                    <option value="">All chemical groups</option>
                    @foreach ($chemicalGroups as $group)
                        <option value="{{ $group->id }}">{{ $group->name }}</option>
                    @endforeach
                </select>
                <select class="gr-input" wire:model.live="filterCategory" aria-label="Category">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                <div class="leads-search-wrap">
                    <i data-lucide="search"></i>
                    <input class="leads-search" type="search" placeholder="Search product, code or batch…" wire:model.live.debounce.300ms="search">
                </div>
            </div>
            <div class="inv-stock-actions">
                <button type="button" class="gr-btn sm" @click="all = !all; open = {}; shut = {}">Expand all</button>
                <button type="button" class="gr-btn sm" wire:click="exportStock">Export</button>
            </div>
        </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Chemical group</th>
                    <th>Pack breakdown</th>
                    <th class="num">Available</th>
                    <th>vs reorder</th>
                    <th class="num">Value</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($groups as $group)
                    @php
                        $product = $group['product'];
                        $pid = $product?->id;
                        $unit = $product?->unit?->code ?? 'kg';
                        $level = (float) ($product?->reorder_level ?? 0);
                        $low = $level > 0 && $group['saleable'] < $level;
                        $pct = $level > 0 ? min(100, ($group['saleable'] / $level) * 50) : 100;
                        $hazard = $product?->hazard_class?->value;
                    @endphp
                    <tr class="click" wire:key="stock-{{ $pid }}" @click="if (all) { shut[{{ $pid }}] = !shut[{{ $pid }}] } else { open[{{ $pid }}] = !open[{{ $pid }}] }">
                        <td>
                            <b>{{ $product?->name }}</b>
                            <div class="gr-mono">{{ $product?->item_code }}</div>
                        </td>
                        <td>
                            {{ $product?->chemicalGroup?->name ?: '—' }}
                            @if ($hazard && $hazard !== 'NONE')
                                <span class="gr-pill danger">{{ ucfirst(strtolower($hazard)) }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="inv-packs">
                                @foreach ($group['batches']->filter(fn ($b) => $b->status === \App\Enums\StockBatchStatus::AVAILABLE && (float) $b->qty_available > 0)->take(4) as $chip)
                                    <span class="inv-pack"><b>{{ rtrim(rtrim(number_format((float) $chip->qty_available, 3, '.', ''), '0'), '.') }}</b> {{ $unit }} · {{ $chip->location?->bin_code }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td class="num"><b>{{ rtrim(rtrim(number_format($group['saleable'], 3, '.', ''), '0'), '.') }} {{ $unit }}</b></td>
                        <td>
                            <span class="inv-bar"><i style="width:{{ $pct }}%;background:{{ $low ? 'var(--danger)' : 'var(--ok)' }}"></i></span>
                            <span class="gr-quiet">{{ $low ? 'Below '.$level : ($level > 0 ? 'Reorder '.$level : 'No reorder') }}</span>
                        </td>
                        <td class="num">{{ format_inr($group['value']) }}</td>
                        <td>
                            @if ($group['status'] === 'out')
                                <span class="inv-status is-out"><i></i>Out of stock</span>
                            @elseif ($group['status'] === 'low')
                                <span class="inv-status is-low"><i></i>Below reorder</span>
                            @else
                                <span class="inv-status"><i></i>Healthy</span>
                            @endif
                        </td>
                        <td style="text-align:right;white-space:nowrap">
                            <a class="gr-btn sm" href="{{ route('inv.stock.show', $product) }}" @click.stop>Details</a>
                        </td>
                    </tr>
                    @foreach ($group['batches'] as $batch)
                        @php
                            $days = $batch->expiry_date ? (int) now()->startOfDay()->diffInDays($batch->expiry_date->copy()->startOfDay(), false) : null;
                            $qty = (float) $batch->qty_available;
                        @endphp
                        <tr class="inv-sub" wire:key="batch-{{ $batch->id }}" x-show="(all && !shut[{{ $pid }}]) || open[{{ $pid }}]" x-cloak>
                            <td><span class="gr-mono">{{ $batch->batch_no }}</span> <span class="gr-quiet">· {{ $batch->location?->bin_code }}</span>
                                @if ($batch->packs->isNotEmpty())
                                    <div class="gr-quiet">{{ $batch->packs->map(fn ($pack) => rtrim(rtrim(number_format((float) $pack->count, 3, '.', ''), '0'), '.').' × '.$pack->pack_label)->join(' + ') }}</div>
                                @endif
                            </td>
                            <td class="gr-muted">Mfg {{ $batch->mfg_date?->format('d M Y') ?: '—' }}</td>
                            <td>
                                <span class="inv-pack"><b>{{ rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.') }}</b> {{ $unit }}</span>
                            </td>
                            <td class="num">{{ rtrim(rtrim(number_format((float) $batch->qty_available, 3, '.', ''), '0'), '.') }} {{ $unit }}</td>
                            <td>
                                Exp {{ $batch->expiry_date?->format('d M Y') ?: '—' }}
                                @if ($days !== null)
                                    <span class="gr-pill {{ $days < 0 ? 'danger' : ($days <= $nearDays ? 'warn' : '') }}">{{ $days < 0 ? 'Expired' : $days.' days' }}</span>
                                @endif
                            </td>
                            <td></td>
                            <td></td>
                            <td style="text-align:right;white-space:nowrap">
                                <a class="gr-btn sm" href="{{ route('inv.stock.show', ['product' => $product, 'batch' => $batch->id]) }}" @click.stop>Details</a>
                            </td>
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="8" class="gr-muted">No stock matches these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    </div>

    @if ($history)
        <div class="gr-drawer-backdrop" style="pointer-events:none" aria-hidden="true"></div>
        <aside class="gr-drawer" style="height:100dvh;max-height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <div>
                    <div class="gr-kpi-label">Stock movement history</div>
                    <strong style="font-size:18px">{{ $history['product']?->name }}</strong>
                    <div class="gr-mono">{{ $history['product']?->item_code }}
                        @if ($history['batch'])
                            <span class="gr-pill info">Batch {{ $history['batch']->batch_no }}</span>
                        @endif
                    </div>
                </div>
                <button type="button" class="gr-icon-btn" wire:click.stop="closeHistory" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body" style="min-height:0">
                <div class="inv-meta">
                    <div><small>On hand (all)</small><b>{{ rtrim(rtrim(number_format($history['on_hand'], 3, '.', ''), '0'), '.') }}</b></div>
                    <div><small>Saleable</small><b>{{ rtrim(rtrim(number_format($history['saleable'], 3, '.', ''), '0'), '.') }}</b></div>
                    <div><small>In this view</small><b>+{{ rtrim(rtrim(number_format($history['in'], 3, '.', ''), '0'), '.') }} / −{{ rtrim(rtrim(number_format($history['out'], 3, '.', ''), '0'), '.') }}</b></div>
                    <div><small>Batches</small><b>{{ $history['batch_count'] }} · reorder {{ rtrim(rtrim(number_format((float) ($history['product']?->reorder_level ?? 0), 3, '.', ''), '0'), '.') ?: '0' }}</b></div>
                </div>
                <div class="inv-toolbar">
                    <select class="gr-input" style="max-width:180px" wire:model.live="historyBatchId">
                        <option value="">All batches</option>
                        @foreach ($history['batches'] as $option)
                            <option value="{{ $option->id }}">{{ $option->batch_no }}</option>
                        @endforeach
                    </select>
                    <select class="gr-input" style="max-width:180px" wire:model.live="historyType">
                        <option value="">All movement types</option>
                        @foreach (\App\Enums\StockMovementType::cases() as $type)
                            <option value="{{ $type->value }}">{{ str_replace('_', ' ', $type->value) }}</option>
                        @endforeach
                    </select>
                    <input class="gr-input" type="date" style="max-width:150px" wire:model.live="historyFrom">
                    <input class="gr-input" type="date" style="max-width:150px" wire:model.live="historyTo">
                    <button type="button" class="gr-btn" wire:click="exportHistory"><i data-lucide="file-output"></i> Export</button>
                </div>
                <div class="gr-table-wrap">
                    <table class="gr-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Reference</th>
                                <th>Batch · zone</th>
                                <th class="num">In</th>
                                <th class="num">Out</th>
                                <th class="num">Balance</th>
                                <th>Reason · by</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($history['rows'] as $row)
                                @php
                                    $movement = $row['movement'];
                                    $ref = $movement->refEntity;
                                    $refText = $ref?->grn_number ?? $ref?->dispatch_number ?? $ref?->invoice_number ?? $ref?->note_number ?? null;
                                @endphp
                                <tr wire:key="move-{{ $movement->id }}">
                                    <td style="white-space:nowrap">{{ $movement->created_at?->timezone('Asia/Kolkata')->format('d M Y H:i') }}</td>
                                    <td><span class="gr-pill {{ $movement->type?->value === 'WRITEOFF' ? 'danger' : ($movement->type?->value === 'ADJUSTMENT' ? 'warn' : 'info') }}">{{ str_replace('_', ' ', $movement->type?->value ?? '') }}</span></td>
                                    <td class="gr-mono">
                                        @if ($movement->ref_entity_type === \App\Models\Dispatch::class)
                                            <a href="{{ route('ops.dispatch.challan', $movement->ref_entity_id) }}">{{ $refText ?: 'Challan' }}</a>
                                        @elseif ($refText)
                                            {{ $refText }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td style="white-space:nowrap"><span class="gr-mono">{{ $movement->batch?->batch_no }}</span> <span class="gr-quiet">· {{ $movement->batch?->location?->bin_code }}</span></td>
                                    <td class="num">{{ $row['in'] ? '+'.rtrim(rtrim(number_format($row['in'], 3, '.', ''), '0'), '.') : '' }}</td>
                                    <td class="num">{{ $row['out'] ? '−'.rtrim(rtrim(number_format($row['out'], 3, '.', ''), '0'), '.') : '' }}</td>
                                    <td class="num"><b>{{ rtrim(rtrim(number_format($row['balance'], 3, '.', ''), '0'), '.') }}</b></td>
                                    <td>{{ $movement->note ?: '—' }}<div class="gr-quiet">by {{ $movement->by?->name ?: '—' }}</div></td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="gr-muted">No ledger rows for this filter. Opening quantities still sit on the batch.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="gr-quiet" style="margin-top:12px">Every row comes from the stock ledger. Rows are not edited or deleted. A correction is a new adjustment row.</p>
            </div>
            <div class="inv-drawer-foot">
                @if ($history['batch'])
                    <a class="gr-btn" href="{{ route('inv.batches', ['batch' => $history['batch']->batch_no]) }}"><i data-lucide="arrow-right"></i> Open batch trace</a>
                @endif
                <button type="button" class="gr-btn" wire:click="closeHistory">Close</button>
            </div>
        </aside>
    @endif

    <x-inv-dock active="stock" />
</section>

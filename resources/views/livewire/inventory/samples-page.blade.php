<section class="gr-content cust-page">
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="leads-kpi-grid cust-kpi-grid" style="grid-template-columns:repeat({{ count($kpis) }}, minmax(0, 1fr))">
        @foreach ($kpis as $kpi)
            @php $active = $status === $kpi['key']; @endphp
            <a href="{{ $kpi['href'] }}" class="leads-kpi {{ $active ? 'is-active' : '' }} tone-{{ $kpi['tone'] }}" wire:navigate>
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">{{ $kpi['label'] }}</span>
                    <span class="leads-kpi-icon"><i data-lucide="{{ $kpi['icon'] }}"></i></span>
                </div>
                <div class="leads-kpi-value">{{ number_format($counts[$kpi['key']] ?? 0) }}</div>
                <div class="leads-kpi-foot">{{ $active ? 'Showing now' : $kpi['foot'] }}</div>
            </a>
        @endforeach
    </div>

    <div class="iv-list-bar">
        <div></div>
        <div class="leads-filter-row">
            @if ($board === 'requests')
                <a href="{{ route('inv.samples', ['status' => 'pending']) }}" class="leads-filter-btn {{ $status === 'pending' ? 'is-active' : '' }}" wire:navigate>Pending approval</a>
                <a href="{{ route('inv.samples', ['status' => 'approved']) }}" class="leads-filter-btn {{ $status === 'approved' ? 'is-active' : '' }}" wire:navigate>Approved</a>
                <a href="{{ route('inv.samples', ['status' => 'rejected']) }}" class="leads-filter-btn {{ $status === 'rejected' ? 'is-active' : '' }}" wire:navigate>Rejected</a>
            @endif
        </div>
        <div class="leads-search-wrap" style="justify-self:end">
            <i data-lucide="search"></i>
            <input
                type="search"
                class="leads-search"
                placeholder="Search sample, buyer, material…"
                wire:model.live.debounce.300ms="search"
            >
        </div>
    </div>

    <div class="gr-table-wrap cust-table-wrap">
        <table class="gr-table cust-table">
            <thead>
                <tr>
                    <th>Sample</th>
                    <th>Party</th>
                    <th>Type</th>
                    <th class="num">Qty</th>
                    <th class="num">Cost</th>
                    <th>{{ $board === 'requests' ? 'Approval' : 'Given' }}</th>
                    <th class="cust-actions-col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($samples as $sample)
                    @php
                        $isLead = $sample->lead_id && ! $sample->customer_id;
                        $cost = (float) $sample->unit_cost * (float) $sample->qty;
                    @endphp
                    <tr wire:key="smp-{{ $sample->id }}" class="cust-row">
                        <td class="gr-mono"><span class="cust-code">{{ $sample->sample_no }}</span></td>
                        <td>
                            <span class="cust-name">{{ $sample->customer_name ?: '—' }}</span>
                        </td>
                        <td>
                            <span class="gr-pill {{ $isLead ? 'info' : '' }}" style="white-space:nowrap">{{ $isLead ? 'New lead' : 'Existing customer' }}</span>
                        </td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) $sample->qty, 3, '.', ''), '0'), '.') }} {{ $sample->unit }}</td>
                        <td class="num">{{ $cost > 0 ? format_inr($cost) : '—' }}</td>
                        <td>
                            @if ($sample->status === 'pending_approval')
                                <span class="cust-status tone-hold">Pending</span>
                            @elseif ($sample->status === 'rejected')
                                <span class="cust-status tone-blacklist">Rejected</span>
                            @elseif ($sample->status === 'sent_back')
                                <span class="cust-status tone-hold">Sent back</span>
                            @elseif ($sample->sample_given || in_array($sample->status, ['issued', 'done'], true))
                                <span class="cust-status tone-active">{{ $board === 'requests' ? 'Approved' : 'Sample given' }}</span>
                            @else
                                <span class="cust-status tone-active">{{ str_replace('_', ' ', $sample->status) }}</span>
                            @endif
                        </td>
                        <td class="cust-actions-col">
                            <div class="cust-actions">
                                <a href="{{ route('inv.samples.show', $sample) }}" class="gr-btn sm" wire:navigate>Details</a>
                                @if ($board === 'requests' && $sample->status === 'pending_approval' && $canApproveSamples)
                                    <button type="button" class="gr-btn sm primary" wire:click="openApprove({{ $sample->id }})">Approve</button>
                                @endif
                                @if ($board === 'issued' && $sample->status === 'issued')
                                    @can('inventory.edit')
                                        <button type="button" class="gr-btn sm" wire:click="startClose({{ $sample->id }})">Close</button>
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="cust-empty">
                            {{ $board === 'requests' ? 'No sample requests here.' : 'No issued samples here.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($approving)
        @php
            $approveIsLead = $approving->lead_id && ! $approving->customer_id;
            $fmtQty = fn ($qty) => rtrim(rtrim(number_format((float) $qty, 3, '.', ''), '0'), '.');
            $approveCost = $approvingLines->sum(fn ($line) => (float) $line->unit_cost * (float) $line->qty);
        @endphp
        <div class="gr-modal-backdrop" wire:click.self="$set('approveId', null)">
            <div class="gr-modal wide" wire:click.stop>
                <div class="gr-modal-head">
                    <div>
                        <strong>Approve {{ $approving->sample_no }}</strong>
                        <div class="gr-quiet">Issue the chemicals, or reject the request. Stock leaves only if you approve.</div>
                    </div>
                    <button type="button" class="gr-icon-btn" wire:click="$set('approveId', null)" aria-label="Close"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:16px">
                    <div class="c360-chip-row">
                        <div class="c360-chip"><span>Party</span><strong>{{ $approving->customer_name }}</strong></div>
                        <span class="gr-pill {{ $approveIsLead ? 'info' : '' }}" style="white-space:nowrap;align-self:center">{{ $approveIsLead ? 'New lead' : 'Existing customer' }}</span>
                        <div class="c360-chip"><span>Agent</span><strong>{{ $approving->salesperson_name ?: '—' }}</strong></div>
                    </div>
                    <div class="gr-table-wrap" style="border-radius:12px">
                        <table class="gr-table cust-table">
                            <thead>
                                <tr>
                                    <th>Chemical</th>
                                    <th>Packing</th>
                                    <th class="num">Qty</th>
                                    <th class="num">Cost</th>
                                    <th style="width:140px">Issue qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($approvingLines as $line)
                                    @php $lineCost = (float) $line->unit_cost * (float) $line->qty; @endphp
                                    <tr wire:key="appr-line-{{ $line->id }}">
                                        <td>
                                            <span class="cust-name">{{ $line->product_name }}</span>
                                            @if ($line->product?->item_code)
                                                <div class="gr-quiet" style="margin-top:2px">{{ $line->product->item_code }}</div>
                                            @endif
                                        </td>
                                        <td>{{ $line->packSize?->label ?: ($line->pack_description ?: '—') }}</td>
                                        <td class="num">{{ $fmtQty($line->qty) }} {{ $line->unit }}</td>
                                        <td class="num">{{ $lineCost > 0 ? format_inr($lineCost) : '—' }}</td>
                                        <td>
                                            @if ($line->status === 'pending_approval')
                                                <input class="gr-input" type="number" min="0" step="0.001" wire:model="approveQtys.{{ $line->id }}">
                                                @error('approveQtys.'.$line->id) <small class="gr-error">{{ $message }}</small> @enderror
                                            @else
                                                <span class="gr-quiet">Issued</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <td colspan="2"><strong>Total</strong></td>
                                    <td class="num"><strong>{{ $fmtQty($approvingLines->sum('qty')) }}</strong></td>
                                    <td class="num"><strong>{{ $approveCost > 0 ? format_inr($approveCost) : '—' }}</strong></td>
                                    <td></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <label>
                        <span class="gr-label">Note</span>
                        <input class="gr-input" wire:model="approveNote" placeholder="Required if you reject">
                        @error('approveNote') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('approveId', null)">Cancel</button>
                    <button type="button" class="gr-btn danger" wire:click="confirmReject">Reject</button>
                    <button type="button" class="gr-btn primary" wire:click="confirmApprove">Approve and issue</button>
                </div>
            </div>
        </div>
    @endif

    @if ($closing)
        <div class="gr-modal-backdrop" wire:click="$set('closeId', null)">
            <div class="gr-modal" wire:click.stop>
                <div class="gr-modal-head">
                    <div>
                        <strong>{{ $closing->sample_no }}</strong>
                        <div class="gr-quiet">{{ $closing->customer_name }} · {{ $closing->product_name }}</div>
                    </div>
                    <button type="button" class="gr-icon-btn" wire:click="$set('closeId', null)" aria-label="Close"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    @if ($closing->feedback_needed)
                        <p class="gr-quiet" style="margin:0">Asked: {{ $closing->feedback_needed }}</p>
                    @endif
                    <label>
                        <span class="gr-label">Remarks</span>
                        <textarea class="gr-input" rows="4" wire:model="closeRemarks" placeholder="What happened with this sample"></textarea>
                        @error('closeRemarks') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <label>
                        <span class="gr-label">Converted to an order</span>
                        <select class="gr-input" wire:model.live="closeConverted">
                            <option value="">Choose</option>
                            <option value="yes">Yes</option>
                            <option value="no">No</option>
                        </select>
                        @error('closeConverted') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('closeId', null)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="completeSample">Complete</button>
                </div>
            </div>
        </div>
    @endif
</section>

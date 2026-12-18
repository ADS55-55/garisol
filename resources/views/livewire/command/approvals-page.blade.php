<section class="gr-content">
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="inv-seg" style="margin-bottom:12px">
        @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'sent_back' => 'Sent back'] as $key => $label)
            <button type="button" class="{{ $activeTab === $key ? 'on' : '' }}" wire:click="setTab('{{ $key }}')">{{ $label }} {{ $tabCounts[$key] ?? 0 }}</button>
        @endforeach
    </div>

    <div class="gr-grid-3" style="margin-bottom:12px">
        <input class="gr-input" placeholder="Requester" wire:model.live.debounce.300ms="requester">
        <input class="gr-input" placeholder="Customer" wire:model.live.debounce.300ms="customer">
        <div style="display:flex;gap:8px">
            <input class="gr-input" type="date" wire:model.live="from">
            <input class="gr-input" type="date" wire:model.live="to">
        </div>
    </div>

    <div class="cmd-chips">
        <button type="button" class="{{ $typeFilter === 'ALL' ? 'on' : '' }}" wire:click="setType('ALL')">All <b>{{ $counts['ALL'] ?? 0 }}</b></button>
        <button type="button" class="{{ $typeFilter === 'SALES' ? 'on' : '' }}" wire:click="setType('SALES')">Sales <b>{{ $counts['SALES'] ?? 0 }}</b></button>
        @foreach ($types as $type)
            <button type="button" class="{{ $typeFilter === $type->value ? 'on' : '' }}" wire:click="setType('{{ $type->value }}')">{{ $type->label() }} <b>{{ $counts[$type->value] ?? 0 }}</b></button>
        @endforeach
    </div>

    @if ($rejectId)
        <div class="gr-card" style="margin-bottom:12px;display:flex;gap:8px;align-items:center">
            <input class="gr-input" style="flex:1" wire:model="rejectReason" placeholder="Reason is required to reject">
            @error('rejectReason') <span class="gr-quiet">{{ $message }}</span> @enderror
            <button type="button" class="gr-btn" wire:click="$set('rejectId', null)">Cancel</button>
            <button type="button" class="gr-btn danger" wire:click="confirmReject">Reject</button>
        </div>
    @endif

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>Request</th>
                    <th>Type</th>
                    <th>Requested</th>
                    <th>By</th>
                    <th>Level</th>
                    <th>Waiting</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    @php
                        $payload = $item->payload ?? [];
                        $summary = $payload['name']
                            ?? $payload['sample_no']
                            ?? $payload['customer_name']
                            ?? $payload['reason']
                            ?? ($item->entity ? class_basename($item->entity_type).' #'.$item->entity_id : '—');
                        $escalated = $approvals->isEscalated($item);
                        $pending = in_array($item->status, [\App\Enums\ApprovalStatus::PENDING_L1, \App\Enums\ApprovalStatus::PENDING_L2], true);
                        $canAct = auth()->user()->can('approve', $item);
                    @endphp
                    <tr wire:key="apr-{{ $item->id }}">
                        <td class="gr-mono">#{{ $item->id }}</td>
                        <td><span class="gr-pill">{{ in_array($item->type, [\App\Enums\ApprovalType::PRICE_VARIANCE, \App\Enums\ApprovalType::CREDIT_BREACH], true) ? 'Sales' : $item->type->label() }}</span></td>
                        <td>{{ is_scalar($summary) ? $summary : '—' }}</td>
                        <td>
                            {{ $item->requestedBy?->name ?? 'Unknown' }}
                            <div class="gr-quiet">{{ $item->created_at?->timezone('Asia/Kolkata')->format('d M · H:i') }}</div>
                        </td>
                        <td>{{ $item->status === \App\Enums\ApprovalStatus::PENDING_L2 ? 'L2' : ($item->status === \App\Enums\ApprovalStatus::PENDING_L1 ? 'L1' : str_replace('_', ' ', $item->status->value)) }}</td>
                        <td>
                            @if ($escalated)
                                <span class="gr-pill danger">{{ $item->created_at?->diffForHumans(now(), true) }} · escalated</span>
                            @else
                                {{ $item->created_at?->diffForHumans(now(), true) }}
                            @endif
                        </td>
                        <td style="text-align:right;white-space:nowrap">
                            @if ($pending && $canAct)
                                <button type="button" class="gr-btn sm primary" wire:click="quickApprove({{ $item->id }})">Approve</button>
                                <button type="button" class="gr-btn sm danger" wire:click="$set('rejectId', {{ $item->id }})">Reject</button>
                            @endif
                            <button type="button" class="gr-btn sm" wire:click="openReview({{ $item->id }})">Review</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="gr-muted">Nothing in this tab.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:12px">{{ $items->links() }}</div>

    @if ($review)
        @php $payload = $review->payload ?? []; @endphp
        <div class="gr-modal-backdrop">
            <div class="gr-modal" role="dialog" aria-modal="true">
                <div class="gr-modal-head">
                    <div>
                        <strong>{{ in_array($review->type, [\App\Enums\ApprovalType::PRICE_VARIANCE, \App\Enums\ApprovalType::CREDIT_BREACH], true) ? 'Sales' : $review->type->label() }}</strong>
                        <p>{{ $review->requestedBy?->name }} · {{ $review->created_at?->timezone('Asia/Kolkata')->format('d M Y · H:i') }}</p>
                    </div>
                    <button type="button" class="gr-icon-btn" wire:click="$set('reviewId', null)" aria-label="Close"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body">
                    @if ($review->type === \App\Enums\ApprovalType::SPECIAL_RATE)
                        <p class="pl-modal-kicker">{{ $payload['customer_name'] ?? 'Customer' }}</p>
                        <div class="pl-code">{{ $payload['item_code'] ?? '' }} {{ $payload['product_name'] ?? 'Product' }}</div>
                        <div class="pl-modal-grid" style="margin-top:14px">
                            <div>
                                <span class="gr-label">From</span>
                                <div class="pl-preview is-set"><b>{{ format_inr($payload['current_rate'] ?? $payload['standard_price'] ?? 0) }}</b><span>Current rate</span></div>
                            </div>
                            <div>
                                <span class="gr-label">To</span>
                                <div class="pl-preview is-set"><b>{{ format_inr($payload['special_rate'] ?? 0) }}</b><span>Requested</span></div>
                            </div>
                        </div>
                        <p class="gr-quiet" style="margin-top:12px">The current rate stays in use until this is approved. Only this product changes.</p>
                    @elseif ($review->type === \App\Enums\ApprovalType::PRICE_VARIANCE)
                        @foreach ($payload['violations'] ?? [] as $violation)
                            <div class="pl-rate-row">
                                <div><b>{{ $violation['item_code'] ?? 'Line' }}</b><span>Floor {{ format_inr($violation['floor_price'] ?? 0) }}</span></div>
                                <b>{{ format_inr($violation['rate'] ?? 0) }}</b>
                            </div>
                        @endforeach
                    @elseif ($review->type === \App\Enums\ApprovalType::CREDIT_BREACH)
                        <div class="pl-modal-grid">
                            <div><span class="gr-label">Limit</span><b>{{ format_inr($review->context_snapshot['credit_limit'] ?? 0) }}</b></div>
                            <div><span class="gr-label">Projected</span><b>{{ format_inr($review->context_snapshot['projected_outstanding'] ?? $payload['grand_total'] ?? 0) }}</b></div>
                        </div>
                    @elseif ($review->type === \App\Enums\ApprovalType::CREDIT_PERIOD)
                        <div class="pl-modal-grid">
                            <div><span class="gr-label">Limit now</span><b>{{ format_inr($review->context_snapshot['current_credit_limit'] ?? 0) }}</b></div>
                            <div><span class="gr-label">Limit requested</span><b>{{ format_inr($payload['credit_limit'] ?? 0) }}</b></div>
                            <div><span class="gr-label">Period now</span><b>{{ $review->context_snapshot['current_credit_period_days'] ?? '—' }} days</b></div>
                            <div><span class="gr-label">Period requested</span><b>{{ $payload['credit_period_days'] ?? '—' }} days</b></div>
                        </div>
                    @elseif ($review->type === \App\Enums\ApprovalType::NEW_CUSTOMER)
                        <div class="pl-code">{{ $payload['name'] ?? 'New customer' }}</div>
                        <p class="gr-quiet">{{ $payload['city'] ?? '' }} · {{ $payload['contact_name'] ?? '' }} · {{ $payload['phone'] ?? '' }}</p>
                        <p class="gr-quiet">GST {{ $payload['gstin'] ?: 'not on file' }} · Limit {{ format_inr($payload['credit_limit'] ?? 0) }} · {{ $payload['credit_period_days'] ?? 0 }} days</p>
                    @elseif ($review->type === \App\Enums\ApprovalType::SAMPLE_ISSUE)
                        <div class="pl-code">{{ $payload['sample_no'] ?? 'Sample' }} · {{ $payload['customer_name'] ?? '' }}</div>
                        <p class="gr-quiet">{{ $payload['item_code'] ?? '' }} {{ $payload['product_name'] ?? '' }} · {{ $payload['qty'] ?? '' }} {{ $payload['unit'] ?? '' }} · {{ format_inr($payload['cost'] ?? 0) }}</p>
                        <p class="gr-quiet">{{ ($payload['party_type'] ?? '') === 'lead' ? 'New lead' : 'Existing customer' }} · Batch {{ $payload['batch_no'] ?? '—' }}</p>
                    @else
                        <p class="gr-quiet">{{ $review->context_snapshot['risk_summary'] ?? 'Open the full request to see every field.' }}</p>
                    @endif
                </div>
                <div class="gr-modal-foot">
                    <a class="gr-btn" href="{{ route('command.approvals.show', $review) }}">Full request</a>
                    @if (in_array($review->status, [\App\Enums\ApprovalStatus::PENDING_L1, \App\Enums\ApprovalStatus::PENDING_L2], true) && auth()->user()->can('approve', $review))
                        <button type="button" class="gr-btn danger" wire:click="$set('rejectId', {{ $review->id }})">Reject</button>
                        <button type="button" class="gr-btn primary" wire:click="quickApprove({{ $review->id }})">Approve</button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</section>

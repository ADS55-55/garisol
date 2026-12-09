<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Approvals</h1>
            <p>One queue for every approval. Sales Head decides first, Management second. Review opens the full decision.</p>
        </div>
        @if ($level === '1')
            <span class="gr-pill">Level 1 only</span>
        @endif
    </div>
    <x-cmd-links :reads="['OPS orders', 'CRM onboarding and rates', 'ACCTS notes', 'INV adjustments']" :acts="['Requester notification']" />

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
                            ?? $payload['customer_name']
                            ?? $payload['reason']
                            ?? ($item->entity ? class_basename($item->entity_type).' #'.$item->entity_id : '—');
                        $escalated = $approvals->isEscalated($item);
                        $pending = in_array($item->status, [\App\Enums\ApprovalStatus::PENDING_L1, \App\Enums\ApprovalStatus::PENDING_L2], true);
                        $canAct = auth()->user()->can('approve', $item);
                    @endphp
                    <tr wire:key="apr-{{ $item->id }}">
                        <td class="gr-mono">#{{ $item->id }}</td>
                        <td><span class="gr-pill">{{ $item->type->label() }}</span></td>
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
                            <a class="gr-btn sm" href="{{ route('command.approvals.show', $item) }}">Review</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="gr-muted">Nothing in this tab.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:12px">{{ $items->links() }}</div>
</section>

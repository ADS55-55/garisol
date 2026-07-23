<section class="gr-content appr-page">
    <div class="appr-head">
        <div>
            <h1 class="gr-heading">Approvals</h1>
            <p class="gr-subheading">Command queue — onboarding, credit, pricing, stock, and notes. Filter by type, open a row for the full review.</p>
        </div>
        <div class="appr-mode">
            <button type="button" class="appr-mode-btn {{ $tab === 'queue' ? 'is-active' : '' }}" wire:click="setTab('queue')">Queue</button>
            <button type="button" class="appr-mode-btn {{ $tab === 'history' ? 'is-active' : '' }}" wire:click="setTab('history')">History</button>
        </div>
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="appr-type-bar" role="tablist" aria-label="Approval types">
        <button
            type="button"
            class="appr-type-chip {{ $typeFilter === 'ALL' ? 'is-active' : '' }}"
            wire:click="setType('ALL')"
        >
            <span>All</span>
            <strong>{{ $counts['ALL'] ?? 0 }}</strong>
        </button>
        @foreach ($types as $type)
            <button
                type="button"
                class="appr-type-chip {{ $typeFilter === $type->value ? 'is-active' : '' }}"
                wire:click="setType('{{ $type->value }}')"
                title="{{ $type->label() }}"
            >
                <span>{{ $type->label() }}</span>
                <strong>{{ $counts[$type->value] ?? 0 }}</strong>
            </button>
        @endforeach
    </div>

    <div class="appr-table-wrap">
        <table class="appr-table">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Requested by</th>
                    <th>Subject</th>
                    <th>Status</th>
                    <th>When</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    @php
                        $itemEscalated = $approvals->isEscalated($item);
                        $payload = $item->payload ?? [];
                        $subject = $payload['name']
                            ?? $payload['customer_name']
                            ?? ($item->entity_type ? class_basename($item->entity_type).' #'.$item->entity_id : '—');
                        $openUrl = route('command.approvals.show', $item);
                    @endphp
                    <tr
                        class="{{ $itemEscalated ? 'is-escalated' : '' }}"
                        wire:key="appr-row-{{ $item->id }}"
                        onclick="window.location='{{ $openUrl }}'"
                        role="link"
                        tabindex="0"
                        onkeydown="if(event.key==='Enter'){window.location='{{ $openUrl }}'}"
                    >
                        <td>
                            <span class="appr-pill">{{ $item->type->label() }}</span>
                        </td>
                        <td>
                            <div class="appr-strong">{{ $item->requestedBy?->name ?? 'Unknown' }}</div>
                        </td>
                        <td>
                            <div class="appr-subject">{{ is_scalar($subject) ? $subject : '—' }}</div>
                        </td>
                        <td>
                            <span class="appr-status {{ $item->status === \App\Enums\ApprovalStatus::PENDING_L2 ? 'warn' : '' }}">
                                {{ str_replace('_', ' ', $item->status->value) }}
                            </span>
                            @if ($itemEscalated)
                                <span class="appr-status warn">Escalated</span>
                            @endif
                        </td>
                        <td class="appr-when">{{ $item->created_at?->timezone('Asia/Kolkata')->format('d M Y H:i') }}</td>
                        <td class="appr-open">
                            <a href="{{ $openUrl }}" class="gr-btn primary" style="height:30px;font-size:11px" onclick="event.stopPropagation()">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="appr-empty">
                            No {{ $tab === 'history' ? 'history' : 'pending' }} items
                            @if ($typeFilter !== 'ALL')
                                for {{ \App\Enums\ApprovalType::tryFrom($typeFilter)?->label() ?? $typeFilter }}
                            @endif.
                            @if ($typeFilter === 'NEW_CUSTOMER' && $tab === 'queue')
                                New customer approvals from agent onboarding land here.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-data-table-pagination :paginator="$items" />
</section>

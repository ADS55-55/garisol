<section class="gr-content">
    <h1 class="gr-heading">Approvals</h1>
    <p class="gr-subheading">Review onboarding, credit, and pricing requests before they become master data.</p>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="gr-tabs">
        <button type="button" class="gr-tab {{ $tab === 'queue' ? 'active' : '' }}" wire:click="setTab('queue')">Queue</button>
        <button type="button" class="gr-tab {{ $tab === 'history' ? 'active' : '' }}" wire:click="setTab('history')">History</button>
    </div>

    <div class="gr-approval-layout">
        <aside class="gr-rail">
            <button type="button" class="gr-rail-item {{ $typeFilter === 'ALL' ? 'active' : '' }}" wire:click="setType('ALL')">
                <span>All types</span>
                <span class="gr-badge">{{ $counts['ALL'] ?? 0 }}</span>
            </button>
            @foreach ($types as $type)
                <button type="button" class="gr-rail-item {{ $typeFilter === $type->value ? 'active' : '' }}" wire:click="setType('{{ $type->value }}')">
                    <span>{{ str_replace('_', ' ', $type->value) }}</span>
                    <span class="gr-badge">{{ $counts[$type->value] ?? 0 }}</span>
                </button>
            @endforeach
        </aside>

        <div>
            @forelse ($items as $item)
                @php
                    $isSelected = $selected?->id === $item->id;
                    $risk = $item->context_snapshot['risk_summary'] ?? null;
                    $itemEscalated = app(\App\Services\ApprovalService::class)->isEscalated($item);
                @endphp
                <article class="gr-approval-card {{ $itemEscalated ? 'escalated' : '' }} {{ $isSelected ? '' : '' }}" wire:key="appr-{{ $item->id }}">
                    <div class="gr-between" style="align-items:flex-start">
                        <div>
                            <div class="gr-row" style="gap:8px;margin-bottom:6px">
                                <span class="gr-pill info">{{ $item->type->value }}</span>
                                <span class="gr-pill {{ $item->status === \App\Enums\ApprovalStatus::PENDING_L2 ? 'warn' : '' }}">{{ $item->status->value }}</span>
                                @if ($itemEscalated)
                                    <span class="gr-pill warn">Escalated</span>
                                @endif
                            </div>
                            <div style="font-weight:600">{{ $item->requestedBy?->name ?? 'Unknown' }}</div>
                            <div class="gr-quiet" style="font-size:11px">{{ $item->created_at?->timezone('Asia/Kolkata')->format('d M Y H:i') }}</div>
                        </div>
                        <button type="button" class="gr-btn {{ $isSelected ? 'primary' : '' }}" wire:click="select({{ $item->id }})">
                            {{ $isSelected ? 'Selected' : 'Open' }}
                        </button>
                    </div>

                    @if ($risk)
                        <div class="gr-risk-strip">{{ $risk }}</div>
                    @endif

                    @if ($isSelected && $selected)
                        <div class="gr-delta">
                            <div class="gr-delta-pane">
                                <div class="gr-kpi-label" style="margin-bottom:8px">Payload</div>
                                @foreach (($selected->payload ?? []) as $key => $value)
                                    <div class="gr-between" style="margin-bottom:4px;gap:8px">
                                        <span class="gr-quiet">{{ $key }}</span>
                                        <span style="text-align:right">{{ is_scalar($value) || is_null($value) ? ($value ?? '∅') : json_encode($value) }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <div class="gr-delta-pane">
                                <div class="gr-kpi-label" style="margin-bottom:8px">Context</div>
                                @forelse (($selected->context_snapshot ?? []) as $key => $value)
                                    <div class="gr-between" style="margin-bottom:4px;gap:8px">
                                        <span class="gr-quiet">{{ $key }}</span>
                                        <span style="text-align:right">{{ is_scalar($value) || is_null($value) ? ($value ?? '∅') : json_encode($value) }}</span>
                                    </div>
                                @empty
                                    <span class="gr-quiet">No context snapshot</span>
                                @endforelse
                            </div>
                        </div>

                        @if ($tab === 'queue' && $canAct)
                            <div style="margin-top:16px;display:grid;gap:10px">
                                <div>
                                    <label class="gr-label">Note</label>
                                    <textarea class="gr-input" wire:model="note" placeholder="Required for reject / send back"></textarea>
                                    @error('note') <div class="gr-error">{{ $message }}</div> @enderror
                                </div>

                                @if ($showModify)
                                    <div class="gr-card" style="padding:14px">
                                        <div class="gr-kpi-label" style="margin-bottom:10px">Modifications (JSON-ish fields)</div>
                                        @foreach ($modifications as $key => $value)
                                            @if (is_scalar($value) || is_null($value))
                                                <div style="margin-bottom:8px">
                                                    <label class="gr-label">{{ $key }}</label>
                                                    <input class="gr-input sm" wire:model="modifications.{{ $key }}">
                                                </div>
                                            @endif
                                        @endforeach
                                        <div class="gr-row">
                                            <button type="button" class="gr-btn primary" wire:click="approveWithModification">Confirm modified approval</button>
                                            <button type="button" class="gr-btn" wire:click="$set('showModify', false)">Cancel</button>
                                        </div>
                                    </div>
                                @else
                                    <div class="gr-row" style="flex-wrap:wrap">
                                        <button type="button" class="gr-btn primary" wire:click="approve">Approve</button>
                                        <button type="button" class="gr-btn" wire:click="$set('showModify', true)">Approve w/ modification</button>
                                        <button type="button" class="gr-btn danger" wire:click="reject">Reject</button>
                                        <button type="button" class="gr-btn" wire:click="sendBack">Send back</button>
                                    </div>
                                @endif
                            </div>
                        @elseif ($tab === 'history')
                            <div class="gr-muted" style="margin-top:12px;font-size:12px">
                                L1: {{ $selected->l1By?->name ?? '—' }} {{ $selected->l1_note ? "· {$selected->l1_note}" : '' }}<br>
                                L2: {{ $selected->l2By?->name ?? '—' }} {{ $selected->l2_note ? "· {$selected->l2_note}" : '' }}
                            </div>
                        @endif
                    @endif
                </article>
            @empty
                <div class="gr-card gr-muted">No approval items in this view.</div>
            @endforelse

            <x-data-table-pagination :paginator="$items" />
        </div>
    </div>
</section>

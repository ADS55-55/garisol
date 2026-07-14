<section class="gr-content"
    x-data="{
        dragging: null,
        onDragStart(id) { this.dragging = id },
        onDrop(column) {
            if (!this.dragging || column === 'overdue') return;
            $wire.moveCard(this.dragging, column);
            this.dragging = null;
        }
    }"
>
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <h1 class="gr-heading">Follow-Ups</h1>
            <p class="gr-subheading">Kanban by next action date. Drop into Today / This Week / Later. Complete by logging a visit.</p>
        </div>
        @can('create', App\Models\Visit::class)
            <button type="button" class="gr-btn primary" onclick="Livewire.dispatch('open-log-visit')">Log visit</button>
        @endcan
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="gr-kanban">
        @foreach ($columns as $column)
            <div
                class="gr-column"
                @if ($column['droppable'])
                    x-on:dragover.prevent
                    x-on:drop.prevent="onDrop('{{ $column['key'] }}')"
                @endif
            >
                <div class="gr-column-title">
                    <span>{{ $column['label'] }}</span>
                    <span class="gr-badge">{{ count($column['cards']) }}</span>
                </div>

                @forelse ($column['cards'] as $visit)
                    @php
                        $subject = $visit->customer?->name ?? $visit->lead?->company_name ?? '—';
                    @endphp
                    <article
                        class="gr-deal"
                        draggable="{{ $column['key'] === 'overdue' ? 'true' : 'true' }}"
                        x-on:dragstart="onDragStart({{ $visit->id }})"
                        wire:key="fu-{{ $visit->id }}"
                    >
                        <div class="gr-between" style="margin-bottom:8px">
                            <span class="gr-pill info">{{ $visit->visit_type?->value }}</span>
                            <span class="gr-mono gr-quiet" style="font-size:10px">{{ $visit->next_action_date?->format('d M') }}</span>
                        </div>
                        <div style="font-weight:700;font-size:13px">{{ $subject }}</div>
                        <div class="gr-muted" style="font-size:12px;margin-top:4px">{{ $visit->next_action ?: 'Follow up' }}</div>
                        <div class="gr-quiet" style="font-size:11px;margin-top:8px">
                            {{ $visit->followUpOwner?->name ?? $visit->by?->name }}
                        </div>
                        <div class="gr-row" style="margin-top:10px;flex-wrap:wrap">
                            <button
                                type="button"
                                class="gr-btn"
                                style="height:28px;font-size:11px"
                                onclick="Livewire.dispatch('open-log-visit', { parentVisitId: {{ $visit->id }} })"
                            >Complete</button>
                            @if ($isSalesHead)
                                <button type="button" class="gr-btn" style="height:28px;font-size:11px" wire:click="openReassign({{ $visit->id }})">Reassign</button>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="gr-muted" style="font-size:12px;padding:8px 4px">No cards</div>
                @endforelse
            </div>
        @endforeach
    </div>
</section>

@if ($reassignVisitId)
    <div class="gr-modal-backdrop" wire:click.self="$set('reassignVisitId', null)">
        <div class="gr-modal">
            <div class="gr-modal-head">
                <strong>Reassign owner</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('reassignVisitId', null)"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-modal-body">
                <label class="gr-label">Sales user</label>
                <select class="gr-input" wire:model="reassignOwnerId">
                    @foreach ($salesUsers as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="gr-modal-foot">
                <button type="button" class="gr-btn" wire:click="$set('reassignVisitId', null)">Cancel</button>
                <button type="button" class="gr-btn primary" wire:click="saveReassign">Save</button>
            </div>
        </div>
    </div>
@endif

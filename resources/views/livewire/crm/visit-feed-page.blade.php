<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <h1 class="gr-heading">Visit Feed</h1>
            <p class="gr-subheading">Field pulse — every conversation, outcome, and next step.</p>
        </div>
        @can('create', App\Models\Visit::class)
            <button type="button" class="gr-btn primary" onclick="Livewire.dispatch('open-log-visit')">Log visit</button>
        @endcan
    </div>

    @if ($flash || session('visit_flash'))
        <div class="gr-flash">{{ $flash ?: session('visit_flash') }}</div>
    @endif

    <div class="gr-feed-layout">
        <div>
            @forelse ($items as $visit)
                @php
                    $subject = $visit->customer?->name ?? $visit->lead?->company_name ?? '—';
                    $ownerType = $visit->by?->user_type?->value ?? 'USER';
                    $names = collect($visit->products_discussed ?? [])->map(function ($item) use ($productLookup) {
                        return is_numeric($item) ? ($productLookup[(int) $item] ?? '#'.$item) : $item;
                    });
                @endphp
                <article class="gr-visit-card" wire:key="visit-{{ $visit->id }}">
                    <div class="gr-between" style="align-items:flex-start">
                        <div class="gr-row" style="align-items:flex-start">
                            <span class="gr-avatar">{{ strtoupper(substr($visit->by?->name ?? '?', 0, 2)) }}</span>
                            <div>
                                <div class="gr-row" style="gap:8px;flex-wrap:wrap">
                                    <strong>{{ $visit->by?->name }}</strong>
                                    <span class="gr-pill info">{{ str_replace('_', '-', $ownerType) }}</span>
                                    <span class="gr-pill">{{ $visit->visit_type?->value }}</span>
                                    <span class="gr-quiet" style="font-size:11px">{{ $visit->visit_date?->timezone('Asia/Kolkata')->format('d M Y H:i') }}</span>
                                </div>
                                <div style="margin-top:4px">
                                    @if ($visit->customer_id)
                                        <a href="{{ route('crm.customers.show', $visit->customer_id) }}" style="color:var(--green-light);font-weight:600">{{ $subject }}</a>
                                    @else
                                        <span style="font-weight:600">{{ $subject }}</span>
                                        <span class="gr-pill warn" style="margin-left:6px">Lead</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <span class="gr-pill {{ $visit->outcome === \App\Enums\VisitOutcome::ORDER_PLACED ? '' : ($visit->outcome === \App\Enums\VisitOutcome::NOT_INTERESTED ? 'danger' : 'info') }}">
                            {{ str_replace('_', ' ', $visit->outcome?->value) }}
                        </span>
                    </div>

                    <blockquote class="gr-quote">{{ $visit->customer_response }}</blockquote>

                    @if ($names->isNotEmpty())
                        <div style="margin-top:8px">
                            @foreach ($names as $name)
                                <span class="gr-tag">{{ $name }}</span>
                            @endforeach
                        </div>
                    @endif

                    @if ($visit->next_action || $visit->next_action_date)
                        <div class="gr-muted" style="margin-top:10px;font-size:12px">
                            Next: {{ $visit->next_action ?: 'Follow up' }}
                            @if ($visit->next_action_date)
                                · <span class="gr-mono">{{ $visit->next_action_date->format('d M Y') }}</span>
                            @endif
                            @if ($visit->followUpOwner)
                                · Owner {{ $visit->followUpOwner->name }}
                            @endif
                        </div>
                    @endif

                    @if ($canAssign)
                        <div class="gr-row" style="margin-top:12px">
                            <button type="button" class="gr-btn" wire:click="openAssign({{ $visit->id }})">Assign follow-up</button>
                        </div>
                    @endif
                </article>
            @empty
                <div class="gr-card gr-muted">No visits yet. Log the first conversation.</div>
            @endforelse

            <x-data-table-pagination :paginator="$items" />
        </div>

        <aside class="gr-rail">
            <div class="gr-card" style="margin-bottom:12px;padding:14px">
                <div class="gr-kpi-label">Visits this week</div>
                <div class="gr-kpi-value" style="font-size:28px">{{ $weekCount }}</div>
            </div>

            <div style="display:grid;gap:10px;padding:4px">
                <div>
                    <label class="gr-label">Person</label>
                    <select class="gr-input sm" wire:model.live="filterPerson">
                        <option value="">Anyone</option>
                        @foreach ($people as $person)
                            <option value="{{ $person->id }}">{{ $person->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="gr-label">Outcome</label>
                    <select class="gr-input sm" wire:model.live="filterOutcome">
                        <option value="">Any</option>
                        @foreach ($outcomes as $outcome)
                            <option value="{{ $outcome->value }}">{{ $outcome->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="gr-label">Type</label>
                    <select class="gr-input sm" wire:model.live="filterType">
                        <option value="">Any</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}">{{ $type->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="gr-label">From</label>
                    <input class="gr-input sm" type="date" wire:model.live="filterFrom">
                </div>
                <div>
                    <label class="gr-label">To</label>
                    <input class="gr-input sm" type="date" wire:model.live="filterTo">
                </div>
                <label class="gr-row" style="font-size:12px">
                    <input type="checkbox" class="gr-check" wire:model.live="unassignedOnly"> Unassigned only
                </label>
            </div>
        </aside>
    </div>
</section>

@if ($assignVisitId)
    <div class="gr-modal-backdrop" wire:click.self="$set('assignVisitId', null)">
        <div class="gr-modal">
            <div class="gr-modal-head">
                <strong>Assign follow-up</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('assignVisitId', null)"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-modal-body" style="display:grid;gap:12px">
                <div>
                    <label class="gr-label">Sales user</label>
                    <select class="gr-input" wire:model="assignForm.follow_up_owner_id">
                        <option value="">Select…</option>
                        @foreach ($people as $person)
                            <option value="{{ $person->id }}">{{ $person->name }} ({{ $person->user_type?->value }})</option>
                        @endforeach
                    </select>
                    @error('follow_up_owner_id') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="gr-label">Due date</label>
                    <input class="gr-input" type="date" wire:model="assignForm.next_action_date">
                </div>
            </div>
            <div class="gr-modal-foot">
                <button type="button" class="gr-btn" wire:click="$set('assignVisitId', null)">Cancel</button>
                <button type="button" class="gr-btn primary" wire:click="saveAssign">Assign & notify</button>
            </div>
        </div>
    </div>
@endif

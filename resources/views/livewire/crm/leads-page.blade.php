<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:8px">
        <div>
            <h1 class="gr-heading">Leads</h1>
            <p class="gr-subheading">Prospects before onboarding. Convert when KYC is ready.</p>
        </div>
        <div class="gr-row">
            @can('create', App\Models\Customer::class)
                <a href="{{ route('crm.onboarding') }}" class="gr-btn">+ New Customer</a>
            @endcan
            @can('create', App\Models\Lead::class)
                <button type="button" class="gr-btn primary" wire:click="openCreate">New lead</button>
            @endcan
        </div>
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <x-data-table-toolbar :search="$search" :per-page="$perPage" />

    <div class="gr-grid-3">
        @forelse ($leads as $lead)
            <article class="gr-card" wire:key="lead-{{ $lead->id }}">
                <div class="gr-between" style="margin-bottom:10px">
                    <span class="gr-pill {{ $lead->status === \App\Enums\LeadStatus::CONVERTING ? 'warn' : ($lead->status === \App\Enums\LeadStatus::CONVERTED ? '' : 'info') }}">{{ $lead->status->value }}</span>
                    <span class="gr-quiet" style="font-size:11px">{{ $lead->visits_count }} visits</span>
                </div>
                <div style="font-size:16px;font-weight:700">{{ $lead->company_name }}</div>
                <div class="gr-muted" style="font-size:12px;margin-top:4px">{{ $lead->contact_name }} · {{ $lead->phone }}</div>
                <div class="gr-quiet" style="font-size:12px;margin-top:8px">{{ $lead->city }} · {{ $lead->source ?: '—' }} · {{ $lead->interest_level ?: '—' }}</div>
                @if ($lead->products_discussed)
                    <div style="margin-top:10px">
                        @foreach ($lead->products_discussed as $product)
                            <span class="gr-tag">{{ $product }}</span>
                        @endforeach
                    </div>
                @endif
                <div class="gr-between" style="margin-top:16px">
                    <span class="gr-quiet" style="font-size:11px">Met by {{ $lead->metBy?->name }}</span>
                    <div class="gr-row">
                        @can('create', App\Models\Visit::class)
                            <button type="button" class="gr-btn" onclick="Livewire.dispatch('open-log-visit', { leadId: {{ $lead->id }} })">Log visit</button>
                        @endcan
                        @if ($lead->status === \App\Enums\LeadStatus::OPEN)
                            <a href="{{ route('crm.onboarding', ['lead' => $lead->id]) }}" class="gr-btn primary">Convert</a>
                        @elseif ($lead->status === \App\Enums\LeadStatus::CONVERTING)
                            <span class="gr-pill warn">In approvals</span>
                        @elseif ($lead->converted_customer_id)
                            <a href="{{ route('crm.customers.show', $lead->converted_customer_id) }}" class="gr-btn">Customer 360</a>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="gr-card gr-muted" style="grid-column:1/-1">No leads yet.</div>
        @endforelse
    </div>

    <x-data-table-pagination :paginator="$leads" />

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal">
                <div class="gr-modal-head">
                    <strong>New lead</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:12px">
                    <div><label class="gr-label">Company</label><input class="gr-input" wire:model="form.company_name">@error('company_name') <div class="gr-error">{{ $message }}</div> @enderror</div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div><label class="gr-label">Contact</label><input class="gr-input" wire:model="form.contact_name"></div>
                        <div><label class="gr-label">Phone</label><input class="gr-input" wire:model="form.phone"></div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div><label class="gr-label">City</label><input class="gr-input" wire:model="form.city"></div>
                        <div><label class="gr-label">Source</label><input class="gr-input" wire:model="form.source"></div>
                    </div>
                    <div><label class="gr-label">Interest</label><input class="gr-input" wire:model="form.interest_level" placeholder="High / Medium / Low"></div>
                    <div><label class="gr-label">Products discussed</label><textarea class="gr-input" wire:model="productsText" placeholder="One per line or comma-separated"></textarea></div>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save">Create lead</button>
                </div>
            </div>
        </div>
    @endif
</section>

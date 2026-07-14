<div>
    @if ($open)
        <div class="gr-modal-backdrop" wire:click.self="$set('open', false)">
            <div class="gr-modal wide">
                <div class="gr-modal-head">
                    <strong>{{ $parentVisitId ? 'Complete follow-up' : 'Log visit' }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('open', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;gap:14px">
                    <div class="gr-row">
                        <button type="button" class="gr-btn {{ $subjectType === 'customer' ? 'primary' : '' }}" wire:click="$set('subjectType', 'customer')" @disabled($parentVisitId)>Customer</button>
                        <button type="button" class="gr-btn {{ $subjectType === 'lead' ? 'primary' : '' }}" wire:click="$set('subjectType', 'lead')" @disabled($parentVisitId)>Lead</button>
                    </div>

                    @if ($selectedCustomer)
                        <div class="gr-card" style="padding:12px">Selected customer: <strong>{{ $selectedCustomer->name }}</strong> <span class="gr-mono gr-quiet">{{ $selectedCustomer->customer_code }}</span></div>
                    @elseif ($selectedLead)
                        <div class="gr-card" style="padding:12px">Selected lead: <strong>{{ $selectedLead->company_name }}</strong> <span class="gr-quiet">{{ $selectedLead->city }}</span></div>
                    @else
                        <div>
                            <label class="gr-label">Search {{ $subjectType }}</label>
                            <input class="gr-input" wire:model.live.debounce.300ms="subjectSearch" placeholder="Name, code, city…">
                            <div class="gr-table-wrap" style="margin-top:8px;max-height:160px;overflow:auto">
                                <table class="gr-table">
                                    <tbody>
                                        @if ($subjectType === 'customer')
                                            @forelse ($customers as $customer)
                                                <tr style="cursor:pointer" wire:click="selectCustomer({{ $customer->id }})">
                                                    <td style="font-weight:600">{{ $customer->name }}</td>
                                                    <td class="gr-mono">{{ $customer->customer_code }}</td>
                                                    <td class="gr-muted">{{ $customer->city }}</td>
                                                </tr>
                                            @empty
                                                <tr><td class="gr-muted">No customers match.</td></tr>
                                            @endforelse
                                        @else
                                            @forelse ($leads as $lead)
                                                <tr style="cursor:pointer" wire:click="selectLead({{ $lead->id }})">
                                                    <td style="font-weight:600">{{ $lead->company_name }}</td>
                                                    <td>{{ $lead->contact_name }}</td>
                                                    <td class="gr-muted">{{ $lead->city }}</td>
                                                </tr>
                                            @empty
                                                <tr><td class="gr-muted">No leads match.</td></tr>
                                            @endforelse
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                            @error('customer_id') <div class="gr-error">{{ $message }}</div> @enderror
                            @error('lead_id') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                    @endif

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div>
                            <label class="gr-label">Visit type</label>
                            <select class="gr-input" wire:model="visitType">
                                @foreach ($types as $type)
                                    <option value="{{ $type->value }}">{{ $type->value }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="gr-label">Date</label>
                            <input class="gr-input" type="datetime-local" wire:model="visitDate">
                            @error('visit_date') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="gr-label">Customer response</label>
                        <textarea class="gr-input" wire:model="customerResponse" placeholder="What did they say?"></textarea>
                        @error('customer_response') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="gr-label">Outcome</label>
                        <select class="gr-input" wire:model.live="outcome">
                            @foreach ($outcomes as $item)
                                <option value="{{ $item->value }}">{{ str_replace('_', ' ', $item->value) }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($showOrderLink)
                        <div class="gr-flash" style="margin:0">
                            Outcome is ORDER PLACED.
                            @php
                                $orderCreate = \App\Support\Navigation::isPortalUser(auth()->user())
                                    ? route('portal.orders.create')
                                    : route('ops.orders.create');
                            @endphp
                            <a href="{{ $orderCreate }}{{ $customerId ? '?customer='.$customerId : '' }}" class="gr-btn primary" style="margin-left:8px;height:28px">Create order →</a>
                        </div>
                    @endif

                    <div>
                        <label class="gr-label">Products discussed</label>
                        <select class="gr-input" multiple size="5" wire:model="productsDiscussed" style="height:auto;min-height:110px">
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}">{{ $product->item_code }} — {{ $product->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div>
                            <label class="gr-label">Next action</label>
                            <input class="gr-input" wire:model="nextAction">
                        </div>
                        <div>
                            <label class="gr-label">Next action date</label>
                            <input class="gr-input" type="date" wire:model="nextActionDate">
                        </div>
                    </div>

                    <div>
                        <label class="gr-label">Attachments</label>
                        <input class="gr-input" type="file" multiple wire:model="attachments">
                        <div wire:loading wire:target="attachments" class="gr-quiet" style="font-size:11px">Uploading…</div>
                        @error('attachments.*') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('open', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save" wire:loading.attr="disabled">Save visit</button>
                </div>
            </div>
        </div>
    @endif
</div>

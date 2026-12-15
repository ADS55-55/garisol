<section class="gr-content so-page">
    @if ($selected)
        <div class="iv-list-bar">
            <div>
                <button type="button" class="gr-btn sm" wire:click="back">Back</button>
            </div>
            <div class="leads-filter-row" style="justify-content:center">
                <strong>{{ $selected['name'] }}</strong>
            </div>
            <div class="st-period">
                <select class="gr-input" wire:model.live="month">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}">{{ \Illuminate\Support\Carbon::create(null, $m, 1)->format('M') }}</option>
                    @endfor
                </select>
                <select class="gr-input" wire:model.live="year">
                    @for ($y = now()->year - 1; $y <= now()->year + 1; $y++)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endfor
                </select>
            </div>
        </div>

        @if ($flash)
            <div class="gr-flash">{{ $flash }}</div>
        @endif

        <div class="leads-kpi-grid so-kpi-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))">
            <div class="leads-kpi tone-converted" style="cursor:default">
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">Customers</span>
                    <span class="leads-kpi-icon"><i data-lucide="users"></i></span>
                </div>
                <div class="leads-kpi-value">{{ $selected['book_size'] }}</div>
                <div class="leads-kpi-foot">On this book</div>
            </div>
            <div class="leads-kpi tone-hold" style="cursor:default">
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">Booked</span>
                    <span class="leads-kpi-icon"><i data-lucide="wallet"></i></span>
                </div>
                <div class="leads-kpi-value">{{ format_inr($selected['booked_actual']) }}</div>
                <div class="leads-kpi-foot">{{ $selected['has_target'] ? $selected['booked_pct'].'% of '.format_inr($selected['booked_target']) : 'Target not set' }}</div>
            </div>
            <div class="leads-kpi tone-open" style="cursor:default">
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">Collected</span>
                    <span class="leads-kpi-icon"><i data-lucide="banknote"></i></span>
                </div>
                <div class="leads-kpi-value">{{ format_inr($selected['collected_actual']) }}</div>
                <div class="leads-kpi-foot">{{ $selected['has_target'] ? $selected['collected_pct'].'% of '.format_inr($selected['collected_target']) : 'Target not set' }}</div>
            </div>
        </div>

        <div class="inv-split">
            <div class="gr-card">
                <div class="gr-kpi-label" style="margin-bottom:10px">Profile</div>
                <div class="gr-between" style="padding:6px 0"><span class="gr-quiet">Login</span><b>{{ $profile?->email }}</b></div>
                <div class="gr-between" style="padding:6px 0"><span class="gr-quiet">Phone</span><span>{{ $profile?->phone ?: '—' }}</span></div>
                <div class="gr-between" style="padding:6px 0"><span class="gr-quiet">Code</span><span>{{ $profile?->employee_code ?: '—' }}</span></div>
                <div class="gr-between" style="padding:6px 0"><span class="gr-quiet">Territory</span><span>{{ $profile?->territory ?: '—' }}</span></div>
                <div class="gr-between" style="padding:6px 0"><span class="gr-quiet">Reports to</span><span>{{ $profile?->reportingManager?->name ?: '—' }}</span></div>
                @if ($selected['is_agent'])
                    <div class="gr-between" style="padding:6px 0"><span class="gr-quiet">Agency</span><span>{{ $profile?->agency_name ?: '—' }}</span></div>
                    <div class="gr-between" style="padding:6px 0"><span class="gr-quiet">Commission</span><span>{{ $profile?->commission_pct !== null ? $profile->commission_pct.'%' : '—' }}</span></div>
                    <div class="gr-between" style="padding:6px 0"><span class="gr-quiet">Agreement till</span><span>{{ $profile?->agreement_valid_till?->format('d M Y') ?: '—' }}</span></div>
                @else
                    <div class="gr-between" style="padding:6px 0"><span class="gr-quiet">Joined</span><span>{{ $profile?->joining_date?->format('d M Y') ?: '—' }}</span></div>
                @endif
                <div class="gr-between" style="padding:6px 0"><span class="gr-quiet">Last login</span><span>{{ $profile?->last_login_at?->timezone('Asia/Kolkata')->format('d M Y H:i') ?: 'Not yet' }}</span></div>
            </div>
            <div>
                @if ($canEdit)
                    <div class="gr-card">
                        <div class="gr-kpi-label" style="margin-bottom:12px">Targets · {{ $monthLabel }}</div>
                        <div class="st-target">
                            <label>Booked target<input class="gr-input" type="number" min="0" step="100" wire:model="bookedTarget"></label>
                            <label>Collected target<input class="gr-input" type="number" min="0" step="100" wire:model="collectedTarget"></label>
                            @error('bookedTarget') <div class="gr-quiet">{{ $message }}</div> @enderror
                            @error('collectedTarget') <div class="gr-quiet">{{ $message }}</div> @enderror
                            <div class="gr-quiet">{{ $selected['days_remaining'] }} days left · {{ format_inr($selected['booked_run_rate_needed']) }}/day booked · {{ format_inr($selected['collected_run_rate_needed']) }}/day collected</div>
                            <div><button type="button" class="gr-btn primary" wire:click="saveTarget">Save targets</button></div>
                        </div>
                    </div>
                @endif
                <div class="gr-card" style="margin-top:12px">
                    <div class="gr-kpi-label" style="margin-bottom:8px">Month on month</div>
                    @foreach ($selected['sparkline']['labels'] as $i => $label)
                        <div class="gr-between" style="padding:4px 0">
                            <span>{{ $label }}</span>
                            <span class="gr-mono">{{ format_inr($selected['sparkline']['booked'][$i] ?? 0) }} booked · {{ format_inr($selected['sparkline']['collected'][$i] ?? 0) }} collected</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="inv-split" style="margin-top:14px">
            <div class="gr-card">
                <div class="gr-kpi-label" style="margin-bottom:8px">Customers ({{ $customers->count() }})</div>
                @forelse ($customers as $customer)
                    @php $row = collect($breakdown)->firstWhere('name', $customer->name); @endphp
                    <div class="ac-esc">
                        <div style="flex:1">
                            <b>{{ $customer->name }}</b>
                            @if ($row)
                                <div class="gr-quiet">Billed {{ format_inr($row['billed']) }} · Collected {{ format_inr($row['collected']) }}</div>
                            @endif
                        </div>
                        @if ($customer->grade)<span class="gr-pill">{{ $customer->grade->code }}</span>@endif
                    </div>
                @empty
                    <p class="gr-muted">No customers on this book.</p>
                @endforelse
            </div>
            <div class="gr-card">
                <div class="gr-kpi-label" style="margin-bottom:8px">Orders and visits</div>
                @foreach ($orders as $order)
                    <div style="padding:8px 0;border-top:1px solid var(--border)"><b>Order {{ $order->so_number }}</b><div class="gr-quiet">{{ format_inr($order->grand_total) }} · {{ $order->order_date?->format('d M Y') }} · {{ $order->status?->value }}</div></div>
                @endforeach
                @foreach ($visits as $visit)
                    <div style="padding:8px 0;border-top:1px solid var(--border)"><b>Visit · {{ $visit->customer?->name ?? $visit->lead?->company_name }}</b><div class="gr-quiet">{{ $visit->visit_date?->timezone('Asia/Kolkata')->format('d M Y H:i') }} · {{ str_replace('_', ' ', $visit->outcome?->value ?? '') }}</div></div>
                @endforeach
                @if ($orders->isEmpty() && $visits->isEmpty())
                    <p class="gr-muted">Nothing logged yet.</p>
                @endif
            </div>
        </div>
    @elseif ($adding)
        <div class="iv-list-bar">
            <div><button type="button" class="gr-btn sm" wire:click="back">Back</button></div>
            <div class="leads-filter-row" style="justify-content:center"><strong>New member</strong></div>
            <div class="st-period">
                <select class="gr-input" wire:model.live="month">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}">{{ \Illuminate\Support\Carbon::create(null, $m, 1)->format('M') }}</option>
                    @endfor
                </select>
                <select class="gr-input" wire:model.live="year">
                    @for ($y = now()->year - 1; $y <= now()->year + 1; $y++)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endfor
                </select>
            </div>
        </div>
        <form wire:submit="saveMember" class="gr-card" style="max-width:760px">
            <div class="leads-filter-row" style="margin-bottom:14px">
                <button type="button" class="leads-filter-btn {{ $memberKind === 'inhouse' ? 'is-active' : '' }}" wire:click="$set('memberKind', 'inhouse')">In-house</button>
                <button type="button" class="leads-filter-btn {{ $memberKind === 'agent' ? 'is-active' : '' }}" wire:click="$set('memberKind', 'agent')">Agent</button>
            </div>
            <div class="st-form">
                <label>Name<input class="gr-input" wire:model="memberName">@error('memberName')<span>{{ $message }}</span>@enderror</label>
                <label>Phone<input class="gr-input" wire:model="memberPhone">@error('memberPhone')<span>{{ $message }}</span>@enderror</label>
                <label>Login email<input class="gr-input" type="email" wire:model="memberEmail">@error('memberEmail')<span>{{ $message }}</span>@enderror</label>
                <label>Territory<input class="gr-input" wire:model="memberTerritory">@error('memberTerritory')<span>{{ $message }}</span>@enderror</label>
                <label>Password<input class="gr-input" type="password" wire:model="memberPassword" autocomplete="new-password">@error('memberPassword')<span>{{ $message }}</span>@enderror</label>
                <label>Confirm password<input class="gr-input" type="password" wire:model="memberPasswordConfirmation" autocomplete="new-password">@error('memberPasswordConfirmation')<span>{{ $message }}</span>@enderror</label>
                @if ($memberKind === 'agent')
                    <label>Agency<input class="gr-input" wire:model="memberAgency">@error('memberAgency')<span>{{ $message }}</span>@enderror</label>
                    <label>Commission %<input class="gr-input" type="number" step="0.01" min="0" wire:model="memberCommission">@error('memberCommission')<span>{{ $message }}</span>@enderror</label>
                    <label>Agreement valid till<input class="gr-input" type="date" wire:model="memberAgreement">@error('memberAgreement')<span>{{ $message }}</span>@enderror</label>
                @else
                    <label>Joining date<input class="gr-input" type="date" wire:model="memberJoining">@error('memberJoining')<span>{{ $message }}</span>@enderror</label>
                    <label>Reports to
                        <select class="gr-input" wire:model="memberManager">
                            <option value="">None</option>
                            @foreach ($managers as $manager)
                                <option value="{{ $manager->id }}">{{ $manager->name }}</option>
                            @endforeach
                        </select>
                        @error('memberManager')<span>{{ $message }}</span>@enderror
                    </label>
                @endif
                <label>Booked target · {{ $monthLabel }}<input class="gr-input" type="number" min="0" step="100" wire:model="bookedTarget">@error('bookedTarget')<span>{{ $message }}</span>@enderror</label>
                <label>Collected target · {{ $monthLabel }}<input class="gr-input" type="number" min="0" step="100" wire:model="collectedTarget">@error('collectedTarget')<span>{{ $message }}</span>@enderror</label>
            </div>
            <div style="margin-top:14px">
                <button type="submit" class="gr-btn primary">Add member</button>
            </div>
        </form>
    @else
        <div class="leads-kpi-grid so-kpi-grid" style="grid-template-columns:repeat(3,minmax(0,1fr))">
            <div class="leads-kpi tone-converted" style="cursor:default">
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">People</span>
                    <span class="leads-kpi-icon"><i data-lucide="users"></i></span>
                </div>
                <div class="leads-kpi-value">{{ $peopleCount }}</div>
                <div class="leads-kpi-foot">{{ $inHouseCount }} in-house · {{ $agentCount }} agents</div>
            </div>
            <div class="leads-kpi tone-hold" style="cursor:default">
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">Booked</span>
                    <span class="leads-kpi-icon"><i data-lucide="wallet"></i></span>
                </div>
                <div class="leads-kpi-value">{{ format_inr($bookedTotal) }}</div>
                <div class="leads-kpi-foot">{{ $monthLabel }}</div>
            </div>
            <div class="leads-kpi tone-open" style="cursor:default">
                <div class="leads-kpi-top">
                    <span class="leads-kpi-label">Collected</span>
                    <span class="leads-kpi-icon"><i data-lucide="banknote"></i></span>
                </div>
                <div class="leads-kpi-value">{{ format_inr($collectedTotal) }}</div>
                <div class="leads-kpi-foot">Cleared receipts</div>
            </div>
        </div>

        <div class="iv-list-bar">
            <div>
                @if ($canAdd)
                    <button type="button" class="gr-btn primary" wire:click="startAdd">Add member</button>
                @endif
            </div>
            <div class="leads-filter-row">
                <button type="button" class="leads-filter-btn {{ $kind === 'all' ? 'is-active' : '' }}" wire:click="$set('kind', 'all')">All</button>
                <button type="button" class="leads-filter-btn {{ $kind === 'inhouse' ? 'is-active' : '' }}" wire:click="$set('kind', 'inhouse')">In-house</button>
                <button type="button" class="leads-filter-btn {{ $kind === 'agent' ? 'is-active' : '' }}" wire:click="$set('kind', 'agent')">Agent</button>
            </div>
            <div class="st-period">
                <select class="gr-input" wire:model.live="month">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}">{{ \Illuminate\Support\Carbon::create(null, $m, 1)->format('M') }}</option>
                    @endfor
                </select>
                <select class="gr-input" wire:model.live="year">
                    @for ($y = now()->year - 1; $y <= now()->year + 1; $y++)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endfor
                </select>
            </div>
        </div>

        <div class="gr-table-wrap so-table-wrap">
            <table class="gr-table so-table">
                <thead>
                    <tr>
                        <th>Person</th>
                        <th>Type</th>
                        <th>Added</th>
                        <th class="num">Customers</th>
                        <th>Booked vs target</th>
                        <th>Collected vs target</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cards as $card)
                        @php $joined = $added[$card['user_id']] ?? null; @endphp
                        <tr wire:key="person-{{ $card['user_id'] }}">
                            <td><b>{{ $card['name'] }}</b></td>
                            <td><span class="gr-pill {{ $card['is_agent'] ? 'info' : '' }}">{{ $card['is_agent'] ? 'Agent' : 'In-house' }}</span></td>
                            <td>{{ $joined ? \Illuminate\Support\Carbon::parse($joined)->format('d M Y') : '—' }}</td>
                            <td class="num">{{ $card['book_size'] }}</td>
                            <td>
                                @if ($card['has_target'])
                                    <span class="inv-bar"><i style="width:{{ min(100, $card['booked_pct']) }}%;background:var(--green)"></i></span>
                                    {{ format_inr($card['booked_actual']) }} · {{ $card['booked_pct'] }}%
                                @else
                                    <span class="gr-quiet">{{ format_inr($card['booked_actual']) }} · not set</span>
                                @endif
                            </td>
                            <td>
                                @if ($card['has_target'])
                                    <span class="inv-bar"><i style="width:{{ min(100, $card['collected_pct']) }}%;background:var(--info)"></i></span>
                                    {{ format_inr($card['collected_actual']) }} · {{ $card['collected_pct'] }}%
                                @else
                                    <span class="gr-quiet">{{ format_inr($card['collected_actual']) }} · not set</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;text-align:right">
                                <button type="button" class="gr-btn sm" wire:click="viewPerson({{ $card['user_id'] }})">View</button>
                                @if (! $card['has_target'] && $canEdit)
                                    <button type="button" class="gr-btn sm" wire:click="openTargets({{ $card['user_id'] }})">Set Target</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="gr-muted">No salespeople in this view.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</section>

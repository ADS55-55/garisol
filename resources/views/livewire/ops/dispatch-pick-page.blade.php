<section class="gr-content gi-page {{ $pane === 'home' ? 'is-home' : '' }}">
    <div class="gi-backrow">
        @if ($pane === 'home')
            <a class="gr-btn" href="{{ route('ops.dispatch') }}" wire:navigate>Back</a>
        @else
            <button type="button" class="gr-btn" wire:click="$set('pane', 'home')">Back</button>
        @endif
        <span class="gi-crumb">Operations <span>›</span> <strong>Dispatch</strong></span>
    </div>

    @error('order')
        <div class="gr-flash" style="border-color:#5c2a2a;color:#ffb4b4">{{ $message }}</div>
    @enderror

    @if ($pane === 'home')
        <div class="gi-hero">
            <div class="gi-hero-copy">
                <h1>Dispatch</h1>
            </div>
            <button type="button" class="gi-fab" wire:click="$set('pane', 'form')">
                <span aria-hidden="true">
                    <svg viewBox="0 0 16 16" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M8 3v10M3 8h10"/></svg>
                </span>
                <b>New dispatch</b>
            </button>
        </div>
        <div class="gi-logbtn">
            <a href="{{ route('ops.dispatch.pick', ['view' => 'log']) }}" wire:navigate>Dispatch log</a>
        </div>
    @elseif ($pane === 'log')
        <div class="gi-log">
            <div class="gi-log-filters" style="grid-template-columns:1.2fr 1fr .8fr .8fr">
                <label>
                    <span>Customer</span>
                    <input class="gr-input" wire:model.live.debounce.300ms="logCustomer" placeholder="Name or code">
                </label>
                <label>
                    <span>Vehicle</span>
                    <input class="gr-input" wire:model.live.debounce.300ms="logVehicle" placeholder="Vehicle number">
                </label>
                <label>
                    <span>From</span>
                    <input class="gr-input" type="date" wire:model.live="logFrom">
                </label>
                <label>
                    <span>To</span>
                    <input class="gr-input" type="date" wire:model.live="logTo">
                </label>
            </div>
            <div class="gr-table-wrap so-table-wrap">
                <table class="gr-table so-table">
                    <thead>
                        <tr>
                            <th>Dispatch</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Order</th>
                            <th>Vehicle</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($log as $row)
                            <tr wire:key="dlog-{{ $row->id }}">
                                <td><span class="so-code">{{ $row->dispatch_number }}</span></td>
                                <td>{{ $row->dispatch_date?->format('d M Y') }}</td>
                                <td>{{ $row->salesOrder?->customer?->name ?: '—' }}</td>
                                <td>{{ $row->salesOrder?->so_number ?: '—' }}</td>
                                <td>{{ $row->vehicle_no ?: '—' }}</td>
                                <td style="white-space:nowrap;text-align:right">
                                    <a class="gr-btn sm" href="{{ route('ops.dispatch.challan.pdf', $row) }}">Delivery challan</a>
                                    <a class="gr-btn sm" href="{{ route('ops.dispatch.gate-pass.pdf', $row) }}">Gate pass</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="gr-empty">No dispatches match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="gi-panel">
            <div class="gi-form-head">
                <h1>New dispatch</h1>
            </div>

            @if ($posted)
                <div class="gr-card" style="margin-bottom:16px">
                    <header class="gr-card-h">
                        <strong>{{ $posted->dispatch_number }} is out of the factory</strong>
                        <span class="gr-card-tools">
                            <a class="gr-btn sm" href="{{ route('ops.dispatch.challan.pdf', $posted) }}">Delivery challan</a>
                            <a class="gr-btn sm primary" href="{{ route('ops.dispatch.gate-pass.pdf', $posted) }}">Gate pass</a>
                        </span>
                    </header>
                </div>
            @endif

            <div class="gr-card" style="display:grid;gap:12px">
                <div style="display:grid;grid-template-columns:1.4fr .8fr;gap:12px">
                    <div>
                        <label class="gr-label">Order</label>
                        <select class="gr-input" wire:model.live="selectedId">
                            @forelse ($orders as $row)
                                <option value="{{ $row['order']->id }}">{{ $row['order']->so_number }} — {{ $row['order']->customer?->name }}</option>
                            @empty
                                <option value="">Nothing waiting</option>
                            @endforelse
                        </select>
                        @error('order') <div class="gr-error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="gr-label">Order number</label>
                        <input class="gr-input" wire:model.live.debounce.400ms="orderNumber" placeholder="GAR/SO/…">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px">
                        <div>
                            <label class="gr-label">Vehicle number</label>
                            <input class="gr-input" wire:model="vehicle_no" placeholder="TN 38 …">
                            @error('vehicle_no') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">E-way bill</label>
                            <input class="gr-input" wire:model="eway_bill_no">
                            @error('eway_bill_no') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Driver name</label>
                            <input class="gr-input" wire:model="driver_name">
                            @error('driver_name') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Driver contact</label>
                            <input class="gr-input" wire:model="driver_phone">
                            @error('driver_phone') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Transporter</label>
                            <input class="gr-input" wire:model="transporter">
                            @error('transporter') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Dispatch date</label>
                            <input type="date" class="gr-input" wire:model="dispatch_date">
                            @error('dispatch_date') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label class="gr-label">Dispatch time</label>
                            <input type="datetime-local" class="gr-input" wire:model="dispatched_at">
                            @error('dispatched_at') <div class="gr-error">{{ $message }}</div> @enderror
                        </div>
                    </div>
                <div style="display:flex;justify-content:flex-end">
                    <button type="button" class="gr-btn primary" wire:click="sendSelected" wire:loading.attr="disabled" wire:target="sendSelected" @disabled(! $selectedId)>Dispatch</button>
                </div>
            </div>
        </div>
    @endif
</section>

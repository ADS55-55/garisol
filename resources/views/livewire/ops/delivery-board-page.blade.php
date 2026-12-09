<section class="gr-content">
    <div class="gr-heading-row">
        <div>
            <h1 class="gr-heading">Deliveries</h1>
            <p class="gr-subheading">Assign a posted dispatch to a delivery employee. Status and proof come back on the same record.</p>
        </div>
    </div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif
    <div class="gr-split" style="display:grid;grid-template-columns:1.4fr .8fr;gap:16px">
        <div class="gr-panel">
            <table class="gr-table">
                <thead><tr><th>Challan</th><th>Customer</th><th>When</th><th>Person</th><th>Delivery</th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td class="gr-mono"><button type="button" class="gr-btn sm" wire:click="pick({{ $row->id }})">{{ $row->dispatch_number }}</button></td>
                            <td>{{ $row->salesOrder?->customer?->name }}</td>
                            <td>{{ $row->scheduled_on?->format('d M') ?: $row->dispatch_date?->format('d M') }} {{ $row->slot }}</td>
                            <td>{{ $row->assignee?->name ?: '—' }}</td>
                            <td>{{ $row->delivery_status?->label() ?: 'Not assigned' }} @if($row->receiver_name) · {{ $row->receiver_name }} @endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="gr-panel" style="padding:16px">
            @if (! $dispatchId)
                <p class="gr-muted">Pick a challan to assign or reschedule it.</p>
            @else
                <div class="d-field" style="display:grid;gap:10px">
                    <label>Delivery person
                        <select class="gr-input" wire:model="employeeId">
                            <option value="">Choose</option>
                            @foreach ($people as $person)
                                <option value="{{ $person->id }}">{{ $person->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Date <input type="date" class="gr-input" wire:model="date"></label>
                    <label>Slot
                        <select class="gr-input" wire:model="slot">
                            <option>Morning</option><option>Afternoon</option><option>Evening</option>
                        </select>
                    </label>
                    <label>Instructions <textarea class="gr-input" wire:model="instructions"></textarea></label>
                    <button type="button" class="gr-btn primary" wire:click="assign">Assign</button>
                    <label>Reschedule note <textarea class="gr-input" wire:model="note"></textarea></label>
                    <button type="button" class="gr-btn" wire:click="reschedule">Reschedule</button>
                    @if ($people->isEmpty())
                        <p class="gr-muted">No active user with the Delivery person type.</p>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>

<div class="phone">
    <div class="d-top">
        <div class="d-row">
            <div class="d-avatar">{{ strtoupper(substr($employee->name, 0, 1)) }}</div>
            <div>
                <strong>Hi, {{ strtok($employee->name, ' ') }}</strong>
                <div class="d-muted">{{ now()->format('D, d M') }} · {{ $vehicle }}</div>
            </div>
            <a href="{{ route('me.home') }}" class="d-muted" style="margin-left:auto">My HR</a>
            <button type="button" class="d-btn" style="width:auto;margin:0;padding:8px 10px" wire:click="$toggle('inbox')">{{ $notices->count() }}</button>
        </div>
        @if ($screen === 'list')
            <div class="d-sum">
                <div><strong>{{ $todayCount }}</strong><div class="d-muted">Today</div></div>
                <div><strong style="color:#4f8cff">{{ $moving }}</strong><div class="d-muted">On the way</div></div>
                <div><strong style="color:#2ea86a">{{ $done }}</strong><div class="d-muted">Delivered</div></div>
            </div>
        @endif
    </div>

    <div class="d-scr">
        @if ($inbox)
            <div class="d-card">
                @forelse ($notices as $notice)
                    <div style="padding:8px 0;border-bottom:1px solid #1c1c1c">
                        <strong>{{ $notice->data['title'] ?? 'Notice' }}</strong>
                        <div class="d-muted">{{ $notice->data['message'] ?? '' }}</div>
                    </div>
                @empty
                    <div class="d-muted">No new notices.</div>
                @endforelse
            </div>
        @elseif ($screen === 'list')
            @forelse ($rows as $row)
                @php $status = $row->delivery_status; @endphp
                <button type="button" class="d-hit" wire:click="open({{ $row->id }})">
                    <div class="d-row">
                        <strong>{{ $row->salesOrder?->customer?->name }}</strong>
                        <span class="d-chip {{ $status === \App\Enums\DeliveryStatus::OUT_FOR_DELIVERY ? 'd-b' : ($status === \App\Enums\DeliveryStatus::DELIVERED ? 'd-g' : ($status === \App\Enums\DeliveryStatus::FAILED ? 'd-r' : ($status === \App\Enums\DeliveryStatus::RESCHEDULED ? 'd-a' : 'd-n'))) }}" style="margin-left:auto">{{ $status?->label() }}</span>
                    </div>
                    <div class="d-muted" style="margin-top:6px">{{ $row->salesOrder?->customer?->address }}</div>
                    <div class="d-muted" style="margin-top:8px">{{ $row->invoices->first()?->invoice_number ?: 'No invoice' }} · {{ $row->lines->sum('qty') }} · {{ $row->scheduled_on?->isToday() ? $row->slot : $row->scheduled_on?->format('d M') }}</div>
                    @if ($row->reschedule_note)
                        <div class="d-note" style="margin-top:8px">{{ $row->reschedule_note }}</div>
                    @endif
                </button>
            @empty
                <div class="d-muted" style="text-align:center;padding:30px">Nothing in this list.</div>
            @endforelse
        @elseif ($current && $screen === 'detail')
            @php
                $customer = $current->salesOrder?->customer;
                $live = $current->delivery_status === \App\Enums\DeliveryStatus::OUT_FOR_DELIVERY;
                $map = 'https://www.google.com/maps/search/?api=1&query='.urlencode((string) $customer?->address);
            @endphp
            <button type="button" class="d-btn" style="width:auto;margin:0 0 12px" wire:click="back">Back</button>
            <h2 style="margin:0 0 8px">{{ $customer?->name }}</h2>
            <div style="margin-bottom:12px"><span class="d-chip d-n">{{ $current->delivery_status?->label() }}</span> <span class="d-muted">{{ $current->dispatch_number }}</span></div>
            @if ($current->reschedule_note)
                <div class="d-note">{{ $current->reschedule_note }}</div>
            @endif
            <div class="d-card">
                <div class="d-muted">Deliver to</div>
                <div>{{ $customer?->address }} {{ $customer?->city }}</div>
                <a class="d-btn" style="width:auto" href="{{ $map }}" target="_blank" rel="noopener">Directions</a>
            </div>
            <div class="d-card">
                <div class="d-muted">Customer contact</div>
                @if ($live)
                    <strong>{{ $customer?->contact_name }}</strong>
                    <div class="d-muted">{{ $customer?->phone }}</div>
                    <div class="d-row" style="margin-top:8px">
                        @if ($customer?->phone)
                            <a class="d-btn" style="width:auto" href="tel:{{ $customer->phone }}">Call</a>
                            <a class="d-btn" style="width:auto" href="https://wa.me/{{ preg_replace('/\D/', '', $customer->phone) }}" target="_blank" rel="noopener">WhatsApp</a>
                        @endif
                    </div>
                    @if ($current->delivery_instructions ?: $customer?->delivery_instructions)
                        <div class="d-note">{{ $current->delivery_instructions ?: $customer?->delivery_instructions }}</div>
                    @endif
                @else
                    <div class="d-note d-lock">Contact and instructions show when you start this delivery.</div>
                @endif
            </div>
            <div class="d-card">
                <div class="d-muted">Documents</div>
                <div>Invoice {{ $current->invoices->first()?->invoice_number ?: '—' }}</div>
                <div>Delivery challan {{ $current->dispatch_number }}</div>
                <div>Scheduled {{ $current->scheduled_on?->format('d M Y') }} · {{ $current->slot }}</div>
            </div>
            <div class="d-card">
                <div class="d-muted">Packages to hand over</div>
                @foreach ($current->lines as $line)
                    <div class="d-row" style="padding:6px 0;border-bottom:1px solid #1d1d1d">
                        <span>{{ $line->salesOrderLine?->product?->name ?: 'Package' }}</span>
                        <span class="d-muted">{{ $line->qty }}</span>
                    </div>
                @endforeach
            </div>
            @if (in_array($current->delivery_status, [\App\Enums\DeliveryStatus::ASSIGNED, \App\Enums\DeliveryStatus::RESCHEDULED], true))
                @if ($current->scheduled_on?->isToday())
                    <button type="button" class="d-btn blue" wire:click="start">Start delivery</button>
                @else
                    <div class="d-note">You can start this delivery on {{ $current->scheduled_on?->format('d M Y') }}.</div>
                @endif
            @endif
            @if ($live)
                <button type="button" class="d-btn pri" wire:click="$set('screen', 'pod')">Mark as delivered</button>
                <button type="button" class="d-btn red" wire:click="$set('screen', 'fail')">Couldn’t deliver</button>
            @endif
        @elseif ($current && $screen === 'pod')
            <button type="button" class="d-btn" style="width:auto" wire:click="$set('screen', 'detail')">Back</button>
            <h2>Proof of delivery</h2>
            <div class="d-muted" style="margin-bottom:12px">{{ $current->salesOrder?->customer?->name }} · {{ $current->invoices->first()?->invoice_number }}</div>
            <div class="d-note" x-data x-init="navigator.geolocation && navigator.geolocation.getCurrentPosition(p => { $wire.latitude = String(p.coords.latitude); $wire.longitude = String(p.coords.longitude) })">Time is recorded when you confirm. @if($latitude) Location captured. @endif</div>
            @if ($error || $errors->any())
                <div class="d-err">Add the receiver’s name and a proof photo to finish.</div>
            @endif
            <div class="d-field"><label>Received by (name) *</label><input class="d-inp" wire:model="receiver"></div>
            <div class="d-field"><label>Designation</label><input class="d-inp" wire:model="designation"></div>
            <div class="d-field">
                <label>Packages handed over</label>
                <select class="d-inp" wire:model.live="handover">
                    <option value="all">All packages</option>
                    <option value="partial">Partial</option>
                </select>
            </div>
            @if ($handover === 'partial')
                <div class="d-note">Partial delivery: say why in remarks. Dispatch will be alerted.</div>
            @endif
            <div class="d-field"><label>Proof photo *</label><input class="d-inp" type="file" accept="image/*" wire:model="proof"></div>
            <div class="d-field"><label>Damage photo</label><input class="d-inp" type="file" accept="image/*" wire:model="damage"></div>
            <div class="d-field"><label>Return slip</label><input class="d-inp" type="file" accept="image/*" wire:model="returnSlip"></div>
            <div class="d-field"><label>Remarks</label><textarea class="d-inp" wire:model="remarks"></textarea></div>
            <button type="button" class="d-btn pri" wire:click="deliver">Confirm delivery</button>
        @elseif ($current && $screen === 'fail')
            <button type="button" class="d-btn" style="width:auto" wire:click="$set('screen', 'detail')">Back</button>
            <h2>Couldn’t deliver</h2>
            @if ($errors->any())
                <div class="d-err">Pick a reason.</div>
            @endif
            <div class="d-field">
                @foreach ($reasons as $item)
                    <label class="d-note"><input type="radio" wire:model="reason" value="{{ $item }}"> {{ $item }}</label>
                @endforeach
            </div>
            <div class="d-field"><label>Details</label><textarea class="d-inp" wire:model="remarks"></textarea></div>
            <div class="d-field"><label>Photo</label><input class="d-inp" type="file" accept="image/*" wire:model="failPhoto"></div>
            <div class="d-note">This goes to Dispatch right away. They can reschedule or reassign it.</div>
            <button type="button" class="d-btn red" wire:click="fail">Report to Dispatch</button>
        @elseif ($current && $screen === 'result')
            <div style="text-align:center;padding:30px 8px">
                <h2>{{ $current->delivery_status === \App\Enums\DeliveryStatus::DELIVERED ? 'Delivery confirmed' : 'Reported to Dispatch' }}</h2>
                <p class="d-muted">{{ $current->salesOrder?->customer?->name }}</p>
                @if ($current->delivery_status === \App\Enums\DeliveryStatus::DELIVERED)
                    <div class="d-note" style="text-align:left">Dispatch record marked Delivered, with proof. The invoice shows the receiver. The customer sees Delivered. It is counted in the delivery completion report.</div>
                @else
                    <div class="d-note" style="text-align:left">Dispatch is alerted. The delivery is Failed. They can reschedule it. The customer order still shows it as out for delivery until it is delivered.</div>
                @endif
                <button type="button" class="d-btn" wire:click="$set('screen', 'list')">Back to today’s list</button>
            </div>
        @endif
    </div>

    <div class="d-tabs">
        <button type="button" class="{{ $tab === 'today' ? 'on' : '' }}" wire:click="$set('tab', 'today'); $set('screen', 'list')">Today</button>
        <button type="button" class="{{ $tab === 'upcoming' ? 'on' : '' }}" wire:click="$set('tab', 'upcoming'); $set('screen', 'list')">Upcoming</button>
        <button type="button" class="{{ $tab === 'history' ? 'on' : '' }}" wire:click="$set('tab', 'history'); $set('screen', 'list')">History</button>
    </div>
</div>

<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start;margin-bottom:16px">
        <div>
            <h1 class="gr-heading">Settings</h1>
            <p class="gr-subheading">Business rules. Change them here.</p>
        </div>
        @can('settings.edit')
            <button type="button" class="gr-btn primary" wire:click="save">Save changes</button>
        @endcan
    </div>
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif

    <div class="gr-card" style="padding:20px;margin-bottom:14px">
        <h3 class="gr-section-title">Company</h3>
        <p class="gr-quiet">Printed on invoices, challans and statements.</p>
        <div style="display:grid;grid-template-columns:1fr 1fr 160px;gap:12px;margin-top:12px">
            <div><label class="gr-label">Legal name</label><input class="gr-input" wire:model="company.legal_name"></div>
            <div><label class="gr-label">GSTIN</label><input class="gr-input" wire:model="company.gstin"></div>
            <div><label class="gr-label">State code</label><input class="gr-input" wire:model="company.state_code"></div>
            <div style="grid-column:1 / -1"><label class="gr-label">Address</label><textarea class="gr-input" wire:model="company.address"></textarea></div>
            <div style="grid-column:1 / -1"><label class="gr-label">Logo</label><input class="gr-input" type="file" accept="image/*" wire:model="logo"></div>
        </div>
    </div>

    <div class="gr-card" style="padding:20px;margin-bottom:14px">
        <h3 class="gr-section-title">Approvals</h3>
        <div class="gr-row" style="justify-content:space-between;padding:10px 0"><div>Approval levels</div>
            <select class="gr-input sm" style="width:180px" wire:model="approval.levels"><option value="2">Two levels</option><option value="1">One level</option></select>
        </div>
        <div class="gr-row" style="justify-content:space-between;padding:10px 0"><div>Escalate after</div>
            <input class="gr-input sm" type="number" style="width:120px" wire:model="approval.escalation_hours">
        </div>
        <label class="gr-row"><input type="checkbox" class="gr-check" wire:model="approval.notify_requester"> Notify requester on every decision</label>
    </div>

    <div class="gr-card" style="padding:20px;margin-bottom:14px">
        <h3 class="gr-section-title">Sales & visits</h3>
        <div class="gr-row" style="justify-content:space-between;padding:8px 0"><span>Visit report deadline (hours)</span><input class="gr-input sm" type="number" style="width:120px" wire:model="visits.deadline_hours"></div>
        <div class="gr-row" style="justify-content:space-between;padding:8px 0"><span>Reminder before deadline (hours)</span><input class="gr-input sm" type="number" style="width:120px" wire:model="visits.reminder_hours"></div>
        <label class="gr-row"><input type="checkbox" class="gr-check" wire:model="visits.auto_mark_overdue"> Auto-mark overdue reports</label>
    </div>

    <div class="gr-card" style="padding:20px;margin-bottom:14px">
        <h3 class="gr-section-title">Inventory</h3>
        <div class="gr-row" style="justify-content:space-between;padding:8px 0"><span>Near-expiry days</span><input class="gr-input sm" type="number" style="width:120px" wire:model="inventory.near_expiry_days"></div>
        <div class="gr-row" style="justify-content:space-between;padding:8px 0"><span>Slow-moving days</span><input class="gr-input sm" type="number" style="width:120px" wire:model="inventory.slow_moving_days"></div>
        <div class="gr-row" style="justify-content:space-between;padding:8px 0"><span>Sample with no trial (days)</span><input class="gr-input sm" type="number" style="width:120px" wire:model="inventory.sample_no_trial_days"></div>
        <div class="gr-row" style="justify-content:space-between;padding:8px 0"><span>Variance approval above %</span><input class="gr-input sm" type="number" step="0.1" style="width:120px" wire:model="inventory.variance_approval_pct"></div>
        <div class="gr-row" style="justify-content:space-between;padding:8px 0"><span>Batch picking rule</span>
            <select class="gr-input sm" style="width:220px" wire:model="inventory.picking_rule"><option value="FEFO">FEFO (earliest expiry)</option><option value="FIFO">FIFO (oldest inward)</option></select>
        </div>
    </div>

    <div class="gr-card" style="padding:20px;margin-bottom:14px">
        <h3 class="gr-section-title">Customers</h3>
        <div class="gr-row" style="justify-content:space-between;padding:8px 0"><span>Dormant after (days)</span><input class="gr-input sm" type="number" style="width:120px" wire:model="customers.dormant_days"></div>
        <div class="gr-row" style="justify-content:space-between;padding:8px 0"><span>Ageing buckets</span><input class="gr-input sm" style="width:240px" wire:model="customers.ageing_buckets"></div>
    </div>

    <div class="gr-card" style="padding:20px">
        <h3 class="gr-section-title">Notifications</h3>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead><tr><th>Event</th><th>In-app</th><th>Email</th><th>WhatsApp</th><th>SMS</th></tr></thead>
                <tbody>
                    @foreach ($events as $event)
                        <tr>
                            <td>{{ $event }}</td>
                            @foreach (['in_app', 'email', 'whatsapp', 'sms'] as $channel)
                                <td style="text-align:center"><input type="checkbox" class="gr-check" wire:model="notifications.{{ $event }}.{{ $channel }}"></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1 class="gr-heading">Post-Dated Cheques</h1>
            <p class="gr-subheading">Cheques held until maturity. Clear them on the date, or record a bounce.</p>
        </div>
    </div>
    <x-inv-links
        :uses="['Receipts (mode PDC)', 'OPS Invoices']"
        :feeds="['Invoice balances', 'Customer bounce count', 'CTRL Grading', 'Notifications']"
    />
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif
    @error('status') <div class="gr-error">{{ $message }}</div> @enderror

    <div class="inv-kpis" style="grid-template-columns:repeat(4,minmax(0,1fr))">
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Held</div><div class="gr-kpi-value">{{ format_inr($heldValue) }}</div><div class="gr-quiet">{{ $heldCount }} cheques</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Maturing in 14 days</div><div class="gr-kpi-value">{{ format_inr($soonValue) }}</div><div class="gr-quiet">Deposit these next</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Cleared · {{ $cursor->format('M') }}</div><div class="gr-kpi-value">{{ format_inr($clearedValue) }}</div><div class="gr-quiet">{{ $clearedCount }} cheques</div></div>
        <div class="gr-card inv-kpi"><div class="gr-kpi-label">Bounced · FY</div><div class="gr-kpi-value">{{ $bouncedCount }}</div><div class="gr-quiet">Counted on the customer</div></div>
    </div>

    @php
        $pad = $cursor->copy()->startOfMonth()->dayOfWeekIso - 1;
        $days = $cursor->daysInMonth;
        $byDay = $rows->filter(fn ($row) => $row->cheque_date && $row->cheque_date->isSameMonth($cursor))->groupBy(fn ($row) => (int) $row->cheque_date->format('j'));
        $tone = fn ($row) => match ($row->status?->value) {
            'CLEARED' => 'cleared',
            'BOUNCED' => 'bounced',
            default => 'held',
        };
    @endphp

    <div class="inv-split">
        <div class="gr-card">
            <div class="gr-between" style="margin-bottom:10px">
                <b>{{ $cursor->format('F Y') }}</b>
                <span>
                    <button type="button" class="gr-btn" wire:click="shiftMonth(-1)">Prev</button>
                    <button type="button" class="gr-btn" wire:click="shiftMonth(1)">Next</button>
                </span>
            </div>
            <div class="ac-cal">
                @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $name)
                    <div class="h">{{ $name }}</div>
                @endforeach
                @for ($i = 0; $i < $pad; $i++)
                    <div class="d mute"></div>
                @endfor
                @for ($day = 1; $day <= $days; $day++)
                    <div class="d {{ $cursor->copy()->day($day)->isToday() ? 'today' : '' }}">
                        <div class="n">{{ $day }}</div>
                        @foreach ($byDay->get($day, collect()) as $cheque)
                            <div class="pdc {{ $tone($cheque) }}">{{ \Illuminate\Support\Str::limit($cheque->customer?->name, 12) }} · {{ format_inr($cheque->amount) }}</div>
                        @endforeach
                    </div>
                @endfor
            </div>
        </div>
        <div class="gr-table-wrap">
            <table class="gr-table">
                <thead><tr><th>Cheque</th><th>Customer</th><th>Matures</th><th class="num">Amount</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr wire:key="pdc-{{ $row->id }}">
                            <td>
                                <span class="gr-mono">{{ $row->reference_no ?: '—' }}</span>
                                <div class="gr-quiet">{{ $row->bank_name }}</div>
                                <div class="gr-mono gr-quiet">{{ $row->receipt_number }}</div>
                            </td>
                            <td><b>{{ $row->customer?->name }}</b></td>
                            <td>{{ $row->cheque_date?->format('d M Y') ?: '—' }}</td>
                            <td class="num">{{ format_inr($row->amount) }}</td>
                            <td><span class="gr-pill {{ $row->status?->value === 'BOUNCED' ? 'danger' : ($row->status?->value === 'CLEARED' ? '' : 'info') }}">{{ str_replace('_', ' ', $row->status?->value ?? '') }}</span></td>
                            <td style="text-align:right;white-space:nowrap">
                                @if ($canEdit && $row->status?->value === 'PENDING_PDC')
                                    <button type="button" class="gr-btn" wire:click="clear({{ $row->id }})">Cleared</button>
                                @endif
                                @if ($canEdit && in_array($row->status?->value, ['PENDING_PDC', 'CLEARED'], true))
                                    <button type="button" class="gr-btn" wire:click="startBounce({{ $row->id }})">Bounced</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="gr-muted">No post-dated cheques yet. Record one from Payment Receipts with mode PDC.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($bouncing)
        <div class="gr-drawer-backdrop" style="pointer-events:none"></div>
        <aside class="gr-drawer" style="height:100dvh;max-height:100dvh;overflow:hidden">
            <div class="gr-drawer-head">
                <strong style="font-size:18px">Record bounce · {{ $bouncing->reference_no ?: $bouncing->receipt_number }}</strong>
                <button type="button" class="gr-icon-btn" wire:click="$set('bounceId', null)" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="gr-drawer-body" style="min-height:0">
                <p class="gr-quiet" style="margin-bottom:12px">{{ $bouncing->customer?->name }} · {{ format_inr($bouncing->amount) }}</p>
                @error('memo') <div class="gr-error">{{ $message }}</div> @enderror
                <div class="inv-form">
                    <div><label class="gr-label">Bounce date</label><input class="gr-input" type="date" wire:model="bounceDate"></div>
                    <div>
                        <label class="gr-label">Bank reason</label>
                        <select class="gr-input" wire:model="bounceReason">
                            @foreach (['Insufficient funds', 'Signature mismatch', 'Payment stopped', 'Account closed', 'Other'] as $reason)
                                <option>{{ $reason }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label class="gr-label">Bank charges (₹)</label><input class="gr-input" type="number" step="0.01" wire:model="bounceCharges"></div>
                    <div>
                        <label class="gr-label">Charge customer via debit note</label>
                        <div class="inv-seg">
                            <button type="button" class="{{ $chargeCustomer ? 'on' : '' }}" wire:click="$set('chargeCustomer', true)">Yes</button>
                            <button type="button" class="{{ $chargeCustomer ? '' : 'on' }}" wire:click="$set('chargeCustomer', false)">No</button>
                        </div>
                    </div>
                    <div class="s2">
                        <label class="gr-label">Bank memo</label>
                        <input type="file" class="gr-input" wire:model="memo" accept=".pdf,.jpg,.jpeg,.png,.webp">
                    </div>
                </div>
                <div class="gr-card" style="margin-top:14px">
                    <div class="gr-kpi-label" style="margin-bottom:8px">What happens</div>
                    <p>The cheque is marked bounced and its allocations are removed. If it had already cleared, the invoice balances come back.</p>
                    <p>The customer bounce count goes up by one.</p>
                    <p>The salesperson and the Sales Head are notified.</p>
                    @if ($chargeCustomer)
                        <p>A debit note for the bank charges is submitted for approval when a memo is attached.</p>
                    @endif
                </div>
            </div>
            <div class="inv-drawer-foot">
                <button type="button" class="gr-btn" wire:click="$set('bounceId', null)">Cancel</button>
                <button type="button" class="gr-btn primary" wire:click="confirmBounce">Confirm bounce</button>
            </div>
        </aside>
    @endif
</section>

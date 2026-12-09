<div>
    @if ($flash)<div class="gr-flash">{{ $flash }}</div>@endif
    <div class="gr-row" style="margin-bottom:14px;flex-wrap:wrap">
        <span class="gr-muted">Recalculate</span>
        <select class="gr-input sm" style="width:160px" wire:model="frequency">
            <option value="monthly">Monthly</option>
            <option value="quarterly">Quarterly</option>
        </select>
        <button type="button" class="gr-btn" wire:click="saveFrequency">Save frequency</button>
        <button type="button" class="gr-btn" wire:click="recalculate">Recalculate now</button>
        <button type="button" class="gr-btn primary" wire:click="openCreate">Add</button>
    </div>
    <p class="gr-quiet" style="margin-top:0">Auto-approval percentages are stored on the grade. They are not applied to the approval queue yet. Cheque bounces stay at 0 until post-dated cheques exist.</p>
    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead><tr><th>Grade</th><th>Sales (12 m)</th><th>Payment behaviour</th><th>Auto-approve</th><th>Customers</th><th></th></tr></thead>
            <tbody>
                @foreach ($grades as $grade)
                    <tr>
                        <td><b>{{ $grade->code }}</b><div class="gr-quiet">{{ $grade->label }}</div></td>
                        <td class="gr-muted">{{ $grade->sales_min !== null ? format_inr($grade->sales_min) : '0' }} – {{ $grade->sales_max !== null ? format_inr($grade->sales_max) : 'open' }}</td>
                        <td class="gr-muted">Delay ≤ {{ $grade->max_avg_payment_delay_days ?? '—' }}d · bounces ≤ {{ $grade->max_cheque_bounces ?? '—' }} · overdue ≤ {{ $grade->max_overdue_percent ?? '—' }}%</td>
                        <td class="gr-muted">Price {{ $grade->auto_approve_price_variance_pct ?? '—' }}% · credit {{ $grade->auto_approve_credit_breach_pct ?? '—' }}%</td>
                        <td class="gr-mono">{{ $grade->customers_count }}</td>
                        <td><button type="button" class="gr-btn" wire:click="openEdit({{ $grade->id }})">Edit</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($showModal)
        <div class="gr-modal-backdrop" wire:click.self="$set('showModal', false)">
            <div class="gr-modal wide">
                <div class="gr-modal-head">
                    <strong>{{ $editingId ? 'Edit grade' : 'New grade' }}</strong>
                    <button type="button" class="gr-icon-btn" wire:click="$set('showModal', false)"><i data-lucide="x"></i></button>
                </div>
                <div class="gr-modal-body" style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div><label class="gr-label">Code</label><input class="gr-input" wire:model="form.code"></div>
                    <div><label class="gr-label">Label</label><input class="gr-input" wire:model="form.label"></div>
                    <div><label class="gr-label">Rank</label><input class="gr-input" type="number" wire:model="form.rank"></div>
                    <div><label class="gr-label">Min sales ₹</label><input class="gr-input" type="number" wire:model="form.sales_min"></div>
                    <div><label class="gr-label">Max sales ₹</label><input class="gr-input" type="number" wire:model="form.sales_max"></div>
                    <div><label class="gr-label">Max avg delay (days)</label><input class="gr-input" type="number" wire:model="form.max_avg_payment_delay_days"></div>
                    <div><label class="gr-label">Max cheque bounces</label><input class="gr-input" type="number" wire:model="form.max_cheque_bounces"></div>
                    <div><label class="gr-label">Max overdue %</label><input class="gr-input" type="number" step="0.01" wire:model="form.max_overdue_percent"></div>
                    <div><label class="gr-label">Auto-approve price variance %</label><input class="gr-input" type="number" step="0.01" wire:model="form.auto_approve_price_variance_pct"></div>
                    <div><label class="gr-label">Auto-approve credit breach %</label><input class="gr-input" type="number" step="0.01" wire:model="form.auto_approve_credit_breach_pct"></div>
                    <div><label class="gr-label">Auto-approve credit period +days</label><input class="gr-input" type="number" wire:model="form.auto_approve_credit_period_days"></div>
                    <label class="gr-row"><input type="checkbox" class="gr-check" wire:model="form.is_active"> Active</label>
                    @error('form.code')<div class="gr-error">{{ $message }}</div>@enderror
                </div>
                <div class="gr-modal-foot">
                    <button type="button" class="gr-btn" wire:click="$set('showModal', false)">Cancel</button>
                    <button type="button" class="gr-btn primary" wire:click="save">Save</button>
                </div>
            </div>
        </div>
    @endif
</div>

@php
    $isLead = $sample->lead_id && ! $sample->customer_id;
    $fmtQty = fn ($qty) => rtrim(rtrim(number_format((float) $qty, 3, '.', ''), '0'), '.');
@endphp

<section class="gr-content smp-page">
    <div class="smp-sheet">
        @if ($flash)
            <div class="gr-flash">{{ $flash }}</div>
        @endif

        <div class="smp-toolbar">
            <a href="{{ route('inv.samples') }}" class="gr-btn sm" wire:navigate>Back to requests</a>
            @if ($sample->delivery_note_no)
                <a href="{{ route('ops.sample-note', $sample) }}" class="gr-btn sm">Delivery note</a>
            @endif
        </div>

        <section class="apd-card smp-card">
            <div class="smp-hero">
                <span class="c360-code">{{ $sample->sample_no }}</span>
                @if ($sample->status === 'pending_approval')
                    <span class="cust-status tone-hold">Pending approval</span>
                @elseif ($sample->status === 'rejected')
                    <span class="cust-status tone-blacklist">Rejected</span>
                @elseif ($sample->sample_given || in_array($sample->status, ['issued', 'done'], true))
                    <span class="cust-status tone-active">Approved</span>
                @else
                    <span class="cust-status tone-active">{{ str_replace('_', ' ', $sample->status) }}</span>
                @endif
            </div>

            <div class="apd-grid smp-facts">
                <div class="apd-field">
                    <span class="apd-label">Party</span>
                    <span class="apd-value">{{ $sample->customer_name ?: '—' }}</span>
                </div>
                <div class="apd-field">
                    <span class="apd-label">Type</span>
                    <span class="gr-pill {{ $isLead ? 'info' : '' }}" style="white-space:nowrap;width:fit-content">{{ $isLead ? 'New lead' : 'Existing customer' }}</span>
                </div>
                <div class="apd-field">
                    <span class="apd-label">Agent</span>
                    <span class="apd-value">{{ $sample->salesperson_name ?: ($approval?->requestedBy?->name ?? '—') }}</span>
                </div>
                <div class="apd-field">
                    <span class="apd-label">Asked on</span>
                    <span class="apd-value">{{ $sample->created_at?->timezone('Asia/Kolkata')->format('d M Y') }}</span>
                </div>
            </div>

            <div class="gr-table-wrap smp-table">
                <table class="gr-table cust-table">
                    <thead>
                        <tr>
                            <th>Chemical</th>
                            <th>Packing</th>
                            <th class="num">Qty</th>
                            <th class="num">Cost</th>
                            @if ($canDecide)
                                <th class="num">Issue</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lines as $line)
                            @php $lineCost = (float) $line->unit_cost * (float) $line->qty; @endphp
                            <tr wire:key="smp-line-{{ $line->id }}">
                                <td>
                                    <span class="cust-name">{{ $line->product_name }}</span>
                                    @if ($line->product?->item_code)
                                        <div class="gr-quiet" style="margin-top:2px">{{ $line->product->item_code }}</div>
                                    @endif
                                </td>
                                <td>{{ $line->packSize?->label ?: ($line->pack_description ?: '—') }}</td>
                                <td class="num">{{ $fmtQty($line->qty) }} {{ $line->unit }}</td>
                                <td class="num">{{ $lineCost > 0 ? format_inr($lineCost) : '—' }}</td>
                                @if ($canDecide)
                                    <td class="num">
                                        @if ($line->status === 'pending_approval')
                                            <input class="gr-input smp-qty" type="number" min="0" step="0.001" wire:model="approveQtys.{{ $line->id }}" aria-label="Issue quantity for {{ $line->product_name }}">
                                            @error('approveQtys.'.$line->id) <small class="gr-error">{{ $message }}</small> @enderror
                                        @else
                                            <span class="gr-quiet">Issued</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                        <tr>
                            <td colspan="2"><strong>Total</strong></td>
                            <td class="num"><strong>{{ $fmtQty($lines->sum('qty')) }}</strong></td>
                            <td class="num"><strong>{{ $cost > 0 ? format_inr($cost) : '—' }}</strong></td>
                            @if ($canDecide)
                                <td></td>
                            @endif
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="smp-notes">
                <div class="apd-field">
                    <span class="apd-label">Remarks</span>
                    <span class="apd-value smp-copy">{{ $sample->remarks ?: '—' }}</span>
                </div>
                <div class="apd-field">
                    <span class="apd-label">Feedback needed</span>
                    <span class="apd-value smp-copy">{{ $sample->feedback_needed ?: '—' }}</span>
                </div>
                @if ($approval?->l1_note || $approval?->l2_note)
                    <div class="apd-field">
                        <span class="apd-label">Approval note</span>
                        <span class="apd-value smp-copy">{{ $approval->l2_note ?: $approval->l1_note }}</span>
                    </div>
                @endif
            </div>

            @if ($canDecide)
                <div class="smp-decide">
                    <label class="smp-note">
                        <span class="apd-label">Note</span>
                        <input class="gr-input" wire:model="approveNote" placeholder="Required if you reject">
                        @error('approveNote') <small class="gr-error">{{ $message }}</small> @enderror
                    </label>
                    <p class="smp-hint">Stock leaves only when you approve.</p>
                    <div class="smp-actions">
                        <button type="button" class="gr-btn danger" wire:click="reject">Reject</button>
                        <button type="button" class="gr-btn primary smp-approve" wire:click="approve">Approve and issue</button>
                    </div>
                </div>
            @endif
        </section>
    </div>
</section>

@php
    $isLead = $sample->lead_id && ! $sample->customer_id;
    $approvalLabel = match (true) {
        $sample->status === 'pending_approval' => 'Pending',
        $sample->status === 'rejected' => 'Rejected',
        $sample->sample_given || in_array($sample->status, ['issued', 'done'], true) => 'Approved',
        default => str_replace('_', ' ', $sample->status),
    };
    $fmtQty = fn ($qty) => rtrim(rtrim(number_format((float) $qty, 3, '.', ''), '0'), '.');
@endphp

<section class="gr-content cust-page">
    <div class="iv-list-bar">
        <div>
            <a href="{{ route('inv.samples') }}" class="gr-btn sm" wire:navigate>Back to requests</a>
        </div>
        <div></div>
        <div></div>
    </div>

    <section class="apd-card" style="max-width:920px;padding:20px 22px">
        <div class="c360-hero-top" style="margin-bottom:20px">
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

        <div class="apd-grid" style="gap:18px 28px;margin-bottom:22px">
            <div class="apd-field">
                <span class="apd-label">Party</span>
                <span class="apd-value">{{ $sample->customer_name ?: '—' }}</span>
            </div>
            <div class="apd-field" style="gap:8px">
                <span class="apd-label">Type</span>
                <span class="gr-pill {{ $isLead ? 'info' : '' }}" style="white-space:nowrap;width:fit-content">{{ $isLead ? 'New lead' : 'Existing customer' }}</span>
            </div>
            <div class="apd-field">
                <span class="apd-label">Approval</span>
                <span class="apd-value">{{ $approvalLabel }}</span>
            </div>
            <div class="apd-field">
                <span class="apd-label">Agent</span>
                <span class="apd-value">{{ $sample->salesperson_name ?: ($approval?->requestedBy?->name ?? '—') }}</span>
            </div>
        </div>

        <div class="gr-table-wrap" style="border-radius:12px">
            <table class="gr-table cust-table">
                <thead>
                    <tr>
                        <th>Chemical</th>
                        <th>Packing</th>
                        <th class="num">Qty</th>
                        <th class="num">Cost</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lines as $line)
                        @php $lineCost = (float) $line->unit_cost * (float) $line->qty; @endphp
                        <tr>
                            <td>
                                <span class="cust-name">{{ $line->product_name }}</span>
                                @if ($line->product?->item_code)
                                    <div class="gr-quiet" style="margin-top:2px">{{ $line->product->item_code }}</div>
                                @endif
                            </td>
                            <td>{{ $line->packSize?->label ?: ($line->pack_description ?: '—') }}</td>
                            <td class="num">{{ $fmtQty($line->qty) }} {{ $line->unit }}</td>
                            <td class="num">{{ $lineCost > 0 ? format_inr($lineCost) : '—' }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td colspan="2"><strong>Total</strong></td>
                        <td class="num"><strong>{{ $fmtQty($lines->sum('qty')) }}</strong></td>
                        <td class="num"><strong>{{ $cost > 0 ? format_inr($cost) : '—' }}</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div style="margin-top:22px;padding-top:18px;border-top:1px solid var(--border);display:grid;gap:16px">
            <div class="apd-field" style="gap:8px">
                <span class="apd-label">Remarks</span>
                <span class="apd-value" style="font-weight:500;line-height:1.5;white-space:pre-wrap">{{ $sample->remarks ?: '—' }}</span>
            </div>
            <div class="apd-field" style="gap:8px">
                <span class="apd-label">Feedback needed</span>
                <span class="apd-value" style="font-weight:500;line-height:1.5;white-space:pre-wrap">{{ $sample->feedback_needed ?: '—' }}</span>
            </div>
            @if ($approval?->l1_note || $approval?->l2_note)
                <div class="apd-field" style="gap:8px">
                    <span class="apd-label">Approval note</span>
                    <span class="apd-value" style="font-weight:500;line-height:1.5;white-space:pre-wrap">{{ $approval->l2_note ?: $approval->l1_note }}</span>
                </div>
            @endif
            @if ($sample->result)
                <div class="apd-field" style="gap:8px">
                    <span class="apd-label">Result</span>
                    <span class="apd-value">{{ $sample->result }}</span>
                </div>
            @endif
        </div>
    </section>
</section>

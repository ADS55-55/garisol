<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Action Inbox</h1>
            <p>Everything past its limit, from the same checks as approvals, accounts, CRM and inventory.</p>
        </div>
    </div>
    <x-cmd-links :reads="['Approvals', 'ACCTS invoices', 'CRM follow-ups', 'INV alerts', 'OPS orders']" :acts="[]" />

    <div class="cmd-chips">
        <button type="button" class="{{ $type === 'all' ? 'on' : '' }}" wire:click="$set('type', 'all')">All <b>{{ $total }}</b></button>
        @foreach (['approval' => 'Approvals', 'invoice' => 'Invoices', 'follow_up' => 'Follow-ups', 'expiry' => 'Near expiry', 'reorder' => 'Low stock'] as $key => $label)
            <button type="button" class="{{ $type === $key ? 'on' : '' }}" wire:click="$set('type', '{{ $key }}')">{{ $label }} <b>{{ $counts[$key] ?? 0 }}</b></button>
        @endforeach
    </div>

    <div class="cmd-inbox">
        @forelse ($items as $item)
            <div class="cmd-row" wire:key="inbox-{{ $loop->index }}">
                <div style="flex:1">
                    <b>{{ $item['label'] }}</b>
                    <small>{{ $item['detail'] }}</small>
                </div>
                <a class="gr-btn sm" href="{{ $item['url'] }}">Open</a>
            </div>
        @empty
            <div class="cmd-row"><div><b>Nothing in this list.</b><small>When a limit is crossed it shows up here with a link to the record.</small></div></div>
        @endforelse
    </div>
</section>

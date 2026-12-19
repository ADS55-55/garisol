<section class="gr-content">
    <div style="text-align:center;margin:8px 0 8px">
        <h1 style="margin:0;font-size:28px;letter-spacing:-.03em;font-weight:600">GST</h1>
        <p class="gr-muted" style="margin:8px 0 0">Output, then input, then the difference for the period you choose.</p>
    </div>

    <div class="gr-row" style="justify-content:center;gap:16px;margin:22px 0">
        <label class="gr-row" style="gap:8px">
            <span class="gr-label" style="margin:0">From</span>
            <input type="date" class="gr-input" wire:model.live="from" style="width:170px">
        </label>
        <label class="gr-row" style="gap:8px">
            <span class="gr-label" style="margin:0">To</span>
            <input type="date" class="gr-input" wire:model.live="to" style="width:170px">
        </label>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;max-width:880px;margin:0 auto">
        @include('livewire.accounts.partials.gst-block', ['title' => 'Output GST', 'rows' => $position['output'], 'foot' => 'Total output GST'])
        @include('livewire.accounts.partials.gst-block', ['title' => 'Input GST', 'rows' => $position['input'], 'foot' => 'Total input GST'])
    </div>

    <div style="max-width:880px;margin:16px auto 0">
        @include('livewire.accounts.partials.gst-block', [
            'title' => 'Difference',
            'rows' => $position['difference'],
            'foot' => $position['difference']['total'] >= 0 ? 'GST payable' : 'GST credit',
            'absolute' => true,
        ])
    </div>
</section>

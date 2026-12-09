<section class="buyer-page">
    <div class="buyer-hero">
        <div>
            <h1 class="buyer-title">Documents</h1>
            <p class="buyer-sub">Your KYC, statements, and certificates. Uploads stay pending until staff verify them.</p>
        </div>
    </div>
    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif
    <div class="buyer-panel" style="margin-bottom:14px;padding:14px">
        <h2 style="margin:0 0 10px">Upload a document</h2>
        <div style="display:grid;gap:8px">
            <input class="gr-input" placeholder="What is this?" wire:model="label">
            <input class="gr-input" type="file" wire:model="file">
            @error('label') <span class="d-err">{{ $message }}</span> @enderror
            @error('file') <span class="d-err">{{ $message }}</span> @enderror
            <button type="button" class="gr-btn primary" wire:click="upload">Upload</button>
        </div>
    </div>
    <div class="buyer-panel" style="margin-bottom:14px">
        <div class="buyer-panel-head"><h2>KYC</h2></div>
        @foreach ($kyc as $row)
            <div style="display:flex;justify-content:space-between;padding:10px 14px;border-bottom:1px solid var(--border)">
                <span>{{ $row['label'] }}</span>
                <span class="gr-pill">{{ $row['status'] }}</span>
            </div>
        @endforeach
    </div>
    <div class="buyer-panel" style="margin-bottom:14px">
        <div class="buyer-panel-head"><h2>Your uploads</h2></div>
        @forelse ($uploads as $upload)
            <div style="display:flex;justify-content:space-between;gap:8px;padding:10px 14px;border-bottom:1px solid var(--border)">
                <a href="{{ route('buyer.uploads.download', $upload) }}">{{ $upload->label }}</a>
                <span class="gr-pill">{{ ucfirst($upload->status) }}</span>
            </div>
        @empty
            <p class="gr-muted" style="padding:14px">No uploads yet.</p>
        @endforelse
    </div>
    <div class="buyer-panel" style="margin-bottom:14px">
        <div class="buyer-panel-head"><h2>Monthly statements</h2></div>
        @foreach (range(0, 5) as $back)
            @php $month = now()->subMonths($back); @endphp
            <div style="padding:10px 14px;border-bottom:1px solid var(--border)">
                <a href="{{ route('buyer.ledger.pdf', ['format' => 'pdf', 'period' => 'custom', 'from' => $month->copy()->startOfMonth()->toDateString(), 'to' => $month->copy()->endOfMonth()->toDateString()]) }}">{{ $month->format('F Y') }}</a>
            </div>
        @endforeach
    </div>
    <div class="buyer-panel">
        <div class="buyer-panel-head"><h2>Quality certificates</h2></div>
        @forelse ($batches as $line)
            <div style="padding:10px 14px;border-bottom:1px solid var(--border)">
                {{ $line->batch?->batch_no }} · {{ $line->batch?->product?->name }}
            </div>
        @empty
            <p class="gr-muted" style="padding:14px">No batches on your invoices yet.</p>
        @endforelse
    </div>
</section>

<section class="gr-content">
    <div class="inv-head">
        <div>
            <h1>Documents & Policies</h1>
            <p>Published documents show up in the employee portal for acknowledgement.</p>
        </div>
    </div>
    <x-inv-links :uses="['Files']" :feeds="['Employee portal']" />
    <div class="gr-card" style="margin-bottom:14px">
        <div class="inv-form">
            <div><label class="gr-label">Title</label><input class="gr-input" wire:model="title"></div>
            <div><label class="gr-label">Category</label><select class="gr-input" wire:model="category"><option>Policy</option><option>Calendar</option><option>Safety</option></select></div>
            <div><label class="gr-label">Visible to</label><select class="gr-input" wire:model="audience"><option value="all">All employees</option><option value="sales">Sales</option><option value="stores">Stores and logistics</option></select></div>
            <div><label class="gr-label">File</label><input type="file" wire:model="file"></div>
            <div style="align-self:end"><button type="button" class="gr-btn primary" wire:click="publish">Publish</button></div>
        </div>
    </div>
    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead><tr><th>Document</th><th>Category</th><th>Visible to</th><th>Published</th><th>Acknowledged</th></tr></thead>
            <tbody>
                @forelse ($documents as $document)
                    <tr>
                        <td><b>{{ $document->title }}</b></td>
                        <td>{{ $document->category }}</td>
                        <td>{{ $document->audience }}</td>
                        <td>{{ $document->published_at?->format('d M Y') }}</td>
                        <td>{{ $document->acks_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="gr-muted">Nothing published yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="portal-pad">
    <div class="gr-between" style="margin-bottom:12px">
        <h1 class="gr-heading" style="font-size:22px;margin:0">Notifications</h1>
        <button type="button" class="gr-btn" wire:click="markAllAsRead">Mark all read</button>
    </div>

    <div class="portal-list">
        @forelse ($items as $n)
            @php
                $data = $n->data;
                $url = \App\Support\NotificationLinks::url($data);
            @endphp
            <button type="button" class="portal-card-link" style="width:100%;text-align:left;cursor:pointer;border:1px solid var(--border);background:{{ $n->read_at ? 'var(--surface)' : 'rgba(31,122,76,.08)' }}"
                    wire:click="open('{{ $n->id }}')">
                <div style="font-weight:700;font-size:13px">{{ $data['title'] ?? 'Update' }}</div>
                <div class="gr-muted" style="font-size:12px;margin-top:4px;line-height:1.45">{{ $data['message'] ?? '' }}</div>
                <div class="gr-quiet" style="font-size:10px;margin-top:8px">
                    {{ $n->created_at?->diffForHumans() }}
                    @if ($url) · tap to open @endif
                </div>
            </button>
        @empty
            <div class="gr-card gr-muted">No notifications.</div>
        @endforelse
    </div>
    <x-data-table-pagination :paginator="$items" />
</section>

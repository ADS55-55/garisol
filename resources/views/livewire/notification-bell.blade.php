<div
    wire:poll.30s
    class="relative"
    x-data
    @click.outside="$wire.set('open', false)"
>
    <button
        type="button"
        class="gr-icon-btn"
        style="position:relative"
        wire:click="toggle"
        title="Notifications"
        aria-label="Notifications"
    >
        <i data-lucide="bell"></i>
        @if ($unreadCount > 0)
            <span style="position:absolute;right:6px;top:6px;min-width:16px;height:16px;padding:0 4px;border-radius:999px;background:var(--danger);color:#fff;font-size:9px;font-weight:700;display:grid;place-items:center">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
        @endif
    </button>

    @if ($open)
        <div style="position:absolute;right:0;top:calc(100% + 8px);width:min(360px,90vw);border:1px solid var(--border-strong);border-radius:12px;background:var(--surface);box-shadow:0 18px 50px rgba(0,0,0,.45);z-index:80;overflow:hidden">
            <div class="gr-between" style="padding:14px 16px;border-bottom:1px solid var(--border)">
                <strong style="font-size:13px">Notifications</strong>
                @if ($unreadCount > 0)
                    <button type="button" wire:click="markAllAsRead" class="gr-btn" style="height:28px;padding:0 10px;font-size:11px">Mark all read</button>
                @endif
            </div>

            <div style="max-height:360px;overflow:auto">
                @forelse ($notifications as $notification)
                    @php
                        $data = $notification->data;
                        $message = $data['message'] ?? ($data['body'] ?? 'System notification');
                        $title = $data['title'] ?? 'Update';
                    @endphp
                    <button
                        type="button"
                        wire:click="markAsRead('{{ $notification->id }}')"
                        style="width:100%;text-align:left;padding:12px 16px;border:0;border-bottom:1px solid var(--border);background:{{ $notification->read_at ? 'transparent' : 'rgba(31,122,76,.08)' }};color:var(--text);cursor:pointer"
                    >
                        <div style="font-size:12px;font-weight:600">{{ $title }}</div>
                        <div class="gr-muted" style="font-size:12px;margin-top:4px;line-height:1.45">{{ $message }}</div>
                        <div class="gr-quiet" style="font-size:10px;margin-top:6px">{{ $notification->created_at?->diffForHumans() }}</div>
                    </button>
                @empty
                    <div class="gr-quiet" style="padding:28px 16px;text-align:center;font-size:12px">No notifications yet.</div>
                @endforelse
            </div>
        </div>
    @endif
</div>

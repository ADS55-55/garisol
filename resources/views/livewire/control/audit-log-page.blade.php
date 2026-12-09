<section class="gr-content">
    <div class="gr-between" style="align-items:flex-start">
        <div>
            <h1 class="gr-heading">Audit Log</h1>
            <p class="gr-subheading">Every change in the system. This record cannot be edited or deleted.</p>
        </div>
        <button type="button" class="gr-btn" wire:click="export">Export</button>
    </div>

    <div class="gr-row" style="margin:16px 0;flex-wrap:wrap">
        <select class="gr-input sm" style="width:180px" wire:model.live="auditUser">
            <option value="">All users</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}">{{ $user->name }}</option>
            @endforeach
        </select>
        <select class="gr-input sm" style="width:160px" wire:model.live="module">
            <option value="">All modules</option>
            @foreach ($modules as $name)
                <option value="{{ $name }}">{{ $name }}</option>
            @endforeach
        </select>
        <input class="gr-input sm" style="width:200px" placeholder="Entity (code, email…)" wire:model.live.debounce.300ms="entity">
        <input class="gr-input sm" type="date" wire:model.live="auditFrom">
        <input class="gr-input sm" type="date" wire:model.live="auditTo">
    </div>

    <div class="gr-table-wrap">
        <table class="gr-table">
            <thead>
                <tr>
                    <th>When</th><th>User</th><th>Action</th><th>Module</th><th>Entity</th><th>Change</th><th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    @php
                        $before = $log->before ?? [];
                        $after = $log->after ?? [];
                        $key = collect(array_unique(array_merge(array_keys($before), array_keys($after))))->first();
                    @endphp
                    <tr>
                        <td class="gr-muted" style="white-space:nowrap">{{ $log->created_at?->timezone('Asia/Kolkata')->format('d M Y H:i:s') }}</td>
                        <td>{{ $log->user?->name ?? 'System' }}</td>
                        <td><span class="gr-pill">{{ $log->action }}</span></td>
                        <td>{{ $log->module ?: class_basename((string) $log->entity_type) }}</td>
                        <td class="gr-mono">{{ $log->entity_label ?: class_basename((string) $log->entity_type) }}</td>
                        <td>
                            @if ($key)
                                <span class="gr-quiet">{{ $key }}:</span>
                                <span class="gr-negative">{{ is_scalar($before[$key] ?? null) || is_null($before[$key] ?? null) ? ($before[$key] ?? '—') : '…' }}</span>
                                →
                                <span class="gr-positive">{{ is_scalar($after[$key] ?? null) || is_null($after[$key] ?? null) ? ($after[$key] ?? '—') : '…' }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="gr-muted">{{ $log->ip }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="gr-muted">No audit rows yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-data-table-pagination :paginator="$logs" />
</section>

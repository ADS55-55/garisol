<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'GARRISOL') · GARRISOL</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body>
@php
    $user = auth()->user();
    $workspace = $workspace ?? ($currentWorkspace ?? 'COMMAND');
    $workspaces = \App\Support\Navigation::workspaces($user);
    $navGroups = \App\Support\Navigation::groups($user, $workspace);
    $workspaceMeta = collect($workspaces)->firstWhere('id', $workspace) ?? ($workspaces[0] ?? ['label' => $workspace]);
@endphp

<div
    x-data="{
        theme: localStorage.getItem('garrisol-theme') || 'dark',
        sidebar: false,
        toggleTheme() {
            this.theme = this.theme === 'dark' ? 'light' : 'dark';
            localStorage.setItem('garrisol-theme', this.theme);
            $nextTick(() => window.refreshIcons && window.refreshIcons());
        }
    }"
    x-bind:data-theme="theme"
    class="gr-shell"
    x-init="$nextTick(() => window.refreshIcons && window.refreshIcons())"
>
    <aside class="gr-sidebar" x-bind:class="{ 'open': sidebar }">
        <div class="gr-brand">
            <span class="gr-logo">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M12 2 21 7v10l-9 5-9-5V7l9-5Z" stroke="currentColor" stroke-width="1.6" fill="rgba(31,122,76,.15)"/><path d="m12 7 4.5 2.5v5L12 17l-4.5-2.5v-5L12 7Z" fill="#1f7a4c"/></svg>
            </span>
            GARRISOL
        </div>

        <div class="gr-workspaces">
            @foreach ($workspaces as $ws)
                <a href="{{ route($ws['home']) }}" class="gr-workspace {{ $workspace === $ws['id'] ? 'active' : '' }}">
                    <i data-lucide="{{ $ws['icon'] }}"></i>
                    <span>{{ $ws['short'] }}</span>
                </a>
            @endforeach
        </div>

        <nav class="gr-nav">
            <div class="gr-nav-label">Workspace · {{ $workspaceMeta['label'] ?? $workspace }}</div>
            @foreach ($navGroups as $group)
                @if (! empty($group['label']))
                    <div class="gr-nav-label">{{ $group['label'] }}</div>
                @endif
                @foreach ($group['items'] as $item)
                    <a href="{{ route($item['route']) }}" class="gr-nav-item {{ request()->routeIs($item['route']) ? 'active' : '' }}">
                        <i data-lucide="{{ $item['icon'] }}"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            @endforeach
        </nav>

        @if ($user->user_type === \App\Enums\UserType::ADMIN || $user->hasRole('ADMIN'))
            <div class="gr-sidebar-foot">
                <a href="{{ route('admin.masters') }}" class="gr-nav-item {{ request()->routeIs('admin.masters') ? 'active' : '' }}">
                    <i data-lucide="database"></i>
                    <span>Masters</span>
                </a>
                <a href="{{ route('admin.users') }}" class="gr-nav-item {{ request()->routeIs('admin.users') ? 'active' : '' }}">
                    <i data-lucide="users"></i>
                    <span>Users</span>
                </a>
            </div>
        @endif

        <div class="gr-user">
            <span class="gr-avatar">{{ strtoupper(substr($user->name, 0, 2)) }}</span>
            <div style="min-width:0;flex:1">
                <div style="font-size:13px;font-weight:600">{{ $user->name }}</div>
                <div class="gr-quiet" style="font-size:11px">{{ $user->user_type?->value ?? 'USER' }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="gr-icon-btn" type="submit" title="Log out"><i data-lucide="log-out"></i></button>
            </form>
        </div>
    </aside>

    <div class="gr-page">
        <header class="gr-topbar">
            <button type="button" class="gr-icon-btn gr-mobile-toggle" x-on:click="sidebar = !sidebar" aria-label="Toggle sidebar">
                <i data-lucide="menu"></i>
            </button>
            <div class="gr-breadcrumb">
                <span>{{ $workspaceMeta['label'] ?? $workspace }}</span>
                <span class="gr-quiet">›</span>
                <strong style="color:var(--text)">{{ $title ?? trim($__env->yieldContent('breadcrumb', $__env->yieldContent('title'))) }}</strong>
            </div>
            <div class="gr-spacer"></div>
            <button type="button" class="gr-search" title="Search">
                <i data-lucide="search"></i>
                <span style="flex:1;text-align:left">Search anything…</span>
                <kbd class="gr-mono">⌘K</kbd>
            </button>
            <livewire:notification-bell />
            <button type="button" class="gr-icon-btn" x-on:click="toggleTheme()" title="Toggle theme">
                <i data-lucide="sun" x-show="theme === 'dark'"></i>
                <i data-lucide="moon" x-show="theme === 'light'"></i>
            </button>
            <span class="gr-avatar">{{ strtoupper(substr($user->name, 0, 2)) }}</span>
        </header>

        <main>
            @isset($slot)
                {{ $slot }}
            @else
                @yield('content')
            @endisset
        </main>
    </div>
</div>

@auth
    <livewire:crm.log-visit-modal />
@endauth

@livewireScripts
<script>
    document.addEventListener('livewire:navigated', () => window.refreshIcons && window.refreshIcons());
    document.addEventListener('livewire:init', () => {
        Livewire.hook('morph.updated', () => window.refreshIcons && window.refreshIcons());
    });
</script>
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'GARRISOL') · GARRISOL</title>
    <script>
        (function () {
            var t = localStorage.getItem('garrisol-theme');
            if (t !== 'light' && t !== 'dark') t = 'dark';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body>
@php
    $user = auth()->user();
    $detectedWorkspace = \App\Support\Navigation::workspaceFromRoute(request()->route()?->getName());
    $workspace = $detectedWorkspace ?? ($workspace ?? ($currentWorkspace ?? 'COMMAND'));
    $workspaces = \App\Support\Navigation::workspaces($user);
    $navGroups = \App\Support\Navigation::groups($user, $workspace);
    $workspaceMeta = collect($workspaces)->firstWhere('id', $workspace) ?? ($workspaces[0] ?? ['label' => $workspace]);
@endphp

<div
    x-data="{
        theme: document.documentElement.getAttribute('data-theme') || 'dark',
        sidebar: false,
        toggleTheme() {
            this.theme = this.theme === 'dark' ? 'light' : 'dark';
            localStorage.setItem('garrisol-theme', this.theme);
            document.documentElement.setAttribute('data-theme', this.theme);
            window.dispatchEvent(new Event('garrisol-theme'));
            $nextTick(() => window.refreshIcons && window.refreshIcons());
        }
    }"
    class="gr-shell"
    x-init="$nextTick(() => window.refreshIcons && window.refreshIcons())"
>
    <aside class="gr-sidebar" x-bind:class="{ 'open': sidebar }">
        <div class="gr-brand">
            <span class="gr-logo">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 8v8L12 21 3.5 16V8L12 3Z" stroke="#111" stroke-width="1.6"/><path d="m12 8 3.8 2.1v4.2L12 16.4 8.2 14.3v-4.2L12 8Z" fill="#111"/></svg>
            </span>
            <span class="gr-brand-copy">
                <b>GARRISOL</b>
                <small>Specialty chemicals</small>
            </span>
        </div>

        <div class="gr-workspaces">
            @foreach ($workspaces as $ws)
                <a href="{{ route($ws['home'], $ws['home_params'] ?? []) }}" class="gr-workspace {{ $workspace === $ws['id'] ? 'active' : '' }}">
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
                    <a href="{{ \App\Support\Navigation::itemUrl($item) }}" class="gr-nav-item {{ \App\Support\Navigation::itemIsActive($item) ? 'active' : '' }}">
                        <i data-lucide="{{ $item['icon'] }}"></i>
                        <span>{{ $item['label'] }}</span>
                        @if (! empty($item['count']))
                            <span class="gr-quiet" style="margin-left:auto;font-size:11px">{{ $item['count'] }}</span>
                        @endif
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="gr-user">
            <span class="gr-avatar">{{ strtoupper(substr($user->name, 0, 2)) }}</span>
            <div style="min-width:0;flex:1">
                <div style="font-size:13px;font-weight:600">{{ $user->name }}</div>
                <div class="gr-quiet" style="font-size:11px">{{ $user->user_type?->value ?? 'USER' }}</div>
                @if ($user->user_type !== \App\Enums\UserType::AGENT)
                    <a href="{{ route('me.home') }}" class="gr-quiet" style="font-size:11px">My HR</a>
                @endif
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
            @if (!empty($headline))
                <div class="gr-top-hello">
                    <strong>{{ $headline }}</strong>
                    @if (!empty($subline))
                        <small>{{ $subline }}</small>
                    @endif
                </div>
            @else
                <div class="gr-breadcrumb">
                    <span>{{ $workspaceMeta['label'] ?? $workspace }}</span>
                    <span class="gr-quiet">›</span>
                    <strong style="color:var(--text)">{{ $title ?? trim($__env->yieldContent('breadcrumb', $__env->yieldContent('title'))) }}</strong>
                </div>
            @endif
            <div class="gr-spacer"></div>
            @if (!empty($topAction))
                <a href="{{ $topAction['url'] }}" class="gr-btn">{{ $topAction['label'] }}</a>
            @endif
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

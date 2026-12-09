<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $title ?? 'Portal') · GARRISOL</title>
    <script>
        (function () {
            var t = localStorage.getItem('garrisol-theme');
            if (t !== 'light' && t !== 'dark') t = 'dark';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    @livewireScriptConfig
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body>
@php
    $user = auth()->user();
    $isInHouse = $user->user_type === \App\Enums\UserType::IN_HOUSE_SALES;
    $tabs = [
        ['id' => 'today', 'label' => 'Today', 'route' => 'portal.today', 'icon' => 'map-pin', 'match' => 'portal.today'],
        ['id' => 'customers', 'label' => 'Customers', 'route' => 'portal.customers', 'icon' => 'building-2', 'match' => 'portal.customers*'],
        ['id' => 'followups', 'label' => 'Follow-ups', 'route' => 'portal.followups', 'icon' => 'bell-ring', 'match' => 'portal.followups'],
        ['id' => 'visits', 'label' => 'Visits', 'route' => 'portal.visits', 'icon' => 'activity', 'match' => 'portal.visits'],
        ['id' => 'orders', 'label' => 'Orders', 'route' => 'portal.orders', 'icon' => 'file-text', 'match' => 'portal.orders*'],
    ];
    if ($isInHouse && $user->can('targets.view')) {
        $tabs[] = ['id' => 'targets', 'label' => 'Targets', 'route' => 'portal.targets', 'icon' => 'target', 'match' => 'portal.targets'];
    }
@endphp

<div
    x-data="{
        theme: document.documentElement.getAttribute('data-theme') || 'dark',
        toggleTheme() {
            this.theme = this.theme === 'dark' ? 'light' : 'dark';
            localStorage.setItem('garrisol-theme', this.theme);
            document.documentElement.setAttribute('data-theme', this.theme);
            window.dispatchEvent(new Event('garrisol-theme'));
            $nextTick(() => window.refreshIcons && window.refreshIcons());
        }
    }"
    class="portal-shell"
    x-init="$nextTick(() => window.refreshIcons && window.refreshIcons())"
>
    <aside class="portal-sidebar">
        <div class="gr-brand">
            <span class="gr-logo">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 8v8L12 21 3.5 16V8L12 3Z" stroke="#111" stroke-width="1.6"/><path d="m12 8 3.8 2.1v4.2L12 16.4 8.2 14.3v-4.2L12 8Z" fill="#111"/></svg>
            </span>
            <span class="gr-brand-copy">
                <b>GARRISOL</b>
                <small>Field portal</small>
            </span>
        </div>
        <nav class="portal-side-nav">
            @foreach ($tabs as $tab)
                <a href="{{ route($tab['route']) }}" class="portal-side-item {{ request()->routeIs($tab['match']) ? 'active' : '' }}">
                    <i data-lucide="{{ $tab['icon'] }}"></i>
                    <span>{{ $tab['label'] }}</span>
                </a>
            @endforeach
            <a href="{{ route('portal.home') }}" class="portal-side-item {{ request()->routeIs('portal.home') ? 'active' : '' }}">
                <i data-lucide="layout-dashboard"></i>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('portal.notifications') }}" class="portal-side-item {{ request()->routeIs('portal.notifications') ? 'active' : '' }}">
                <i data-lucide="bell"></i>
                <span>Notifications</span>
            </a>
        </nav>
        <div class="gr-user" style="margin-top:auto">
            <span class="gr-avatar">{{ strtoupper(substr($user->name, 0, 2)) }}</span>
            <div style="min-width:0;flex:1">
                <div style="font-size:13px;font-weight:600">{{ $user->name }}</div>
                <div class="gr-quiet" style="font-size:11px">{{ $user->user_type?->value }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="gr-icon-btn" type="submit"><i data-lucide="log-out"></i></button>
            </form>
        </div>
    </aside>

    <div class="portal-main">
        <header class="portal-top">
            <div>
                <div class="portal-top-hello">Hi, {{ explode(' ', $user->name)[0] }}</div>
                <div class="portal-top-date">{{ now()->format('l, d M Y') }}</div>
            </div>
            <div class="gr-row" style="gap:6px">
                <a href="{{ route('portal.notifications') }}" class="gr-icon-btn" title="Notifications"><i data-lucide="bell"></i></a>
                <button type="button" class="gr-icon-btn" x-on:click="toggleTheme()" title="Toggle theme"><i data-lucide="sun" x-show="theme==='dark'"></i><i data-lucide="moon" x-show="theme==='light'" x-cloak></i></button>
            </div>
        </header>

        <main class="portal-content">
            @isset($slot)
                {{ $slot }}
            @else
                @yield('content')
            @endisset
        </main>
    </div>

    <nav class="portal-tabbar" aria-label="Portal">
        @foreach ($tabs as $tab)
            <a href="{{ route($tab['route']) }}" class="portal-tab {{ request()->routeIs($tab['match']) ? 'active' : '' }}">
                <i data-lucide="{{ $tab['icon'] }}"></i>
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
    </nav>
</div>

@auth
    <livewire:crm.log-visit-modal />
@endauth

<script>
    document.addEventListener('livewire:navigated', () => window.refreshIcons && window.refreshIcons());
    document.addEventListener('livewire:init', () => {
        Livewire.hook('morph.updated', () => window.refreshIcons && window.refreshIcons());
    });
</script>
</body>
</html>

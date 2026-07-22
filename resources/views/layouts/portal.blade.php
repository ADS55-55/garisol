<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $title ?? 'Portal') · GARRISOL</title>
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
        theme: localStorage.getItem('garrisol-theme') || 'dark',
        toggleTheme() {
            this.theme = this.theme === 'dark' ? 'light' : 'dark';
            localStorage.setItem('garrisol-theme', this.theme);
            $nextTick(() => window.refreshIcons && window.refreshIcons());
        }
    }"
    x-bind:data-theme="theme"
    class="portal-shell"
    x-init="$nextTick(() => window.refreshIcons && window.refreshIcons())"
>
    <aside class="portal-sidebar">
        <div class="gr-brand" style="padding:18px 16px">
            <span class="gr-logo">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M12 2 21 7v10l-9 5-9-5V7l9-5Z" stroke="currentColor" stroke-width="1.6" fill="rgba(31,122,76,.15)"/><path d="m12 7 4.5 2.5v5L12 17l-4.5-2.5v-5L12 7Z" fill="#1f7a4c"/></svg>
            </span>
            GARRISOL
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
        <div class="gr-user" style="margin-top:auto;border-top:1px solid var(--border)">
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
                <button type="button" class="gr-icon-btn" x-on:click="toggleTheme()"><i data-lucide="sun" x-show="theme==='dark'"></i><i data-lucide="moon" x-show="theme==='light'"></i></button>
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

@livewireScripts
<script>
    document.addEventListener('livewire:navigated', () => window.refreshIcons && window.refreshIcons());
    document.addEventListener('livewire:init', () => {
        Livewire.hook('morph.updated', () => window.refreshIcons && window.refreshIcons());
    });
</script>
</body>
</html>

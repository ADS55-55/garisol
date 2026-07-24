<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $title ?? 'Buyer') · GARRISOL</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body>
@php
    /** @var \App\Models\Buyer|null $buyer */
    $buyer = auth('buyer')->user();
    $nav = [
        ['label' => 'Home', 'route' => 'buyer.home', 'match' => 'buyer.home'],
        ['label' => 'Orders', 'route' => 'buyer.orders', 'match' => 'buyer.orders*'],
        ['label' => 'Outstanding', 'route' => 'buyer.outstanding', 'match' => 'buyer.outstanding'],
        ['label' => 'Products', 'route' => 'buyer.products', 'match' => 'buyer.products'],
    ];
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
    class="buyer-shell"
    x-init="$nextTick(() => window.refreshIcons && window.refreshIcons())"
>
    <header class="buyer-topbar">
        <a href="{{ route('buyer.home') }}" class="buyer-brand" wire:navigate>
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 2 21 7v10l-9 5-9-5V7l9-5Z" stroke="#2e9e63" stroke-width="1.5" fill="rgba(31,122,76,.14)"/>
                <path d="m12 7 4.5 2.5v5L12 17l-4.5-2.5v-5L12 7Z" fill="#1f7a4c"/>
            </svg>
            <span>GARRISOL</span>
            <em>Buyer</em>
        </a>

        <nav class="buyer-nav">
            @foreach ($nav as $item)
                <a
                    href="{{ route($item['route']) }}"
                    class="buyer-nav-link {{ request()->routeIs($item['match']) ? 'is-active' : '' }}"
                    wire:navigate
                >{{ $item['label'] }}</a>
            @endforeach
        </nav>

        <div class="buyer-top-actions">
            <a href="{{ route('buyer.orders.create') }}" class="gr-btn primary buyer-cta" wire:navigate>Place new order</a>
            @if ($buyer)
                <div class="buyer-account">
                    <strong>{{ $buyer->name }}</strong>
                    <span>{{ $buyer->customer_code }}</span>
                </div>
            @endif
            <button type="button" class="gr-icon-btn" x-on:click="toggleTheme()" title="Toggle theme">
                <i data-lucide="sun" x-show="theme === 'dark'"></i>
                <i data-lucide="moon" x-show="theme === 'light'" x-cloak></i>
            </button>
            <form method="POST" action="{{ route('buyer.logout') }}">
                @csrf
                <button type="submit" class="gr-btn">Sign out</button>
            </form>
        </div>
    </header>

    <main class="buyer-main">
        {{ $slot }}
    </main>
</div>
@livewireScripts
</body>
</html>

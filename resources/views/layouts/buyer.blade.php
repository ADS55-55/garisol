<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $title ?? 'Buyer') · GARRISOL</title>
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
    <style>
        @media (max-width: 820px) {
            .buyer-nav, .buyer-cta, .buyer-account, .buyer-signout { display: none !important; }
            .buyer-topbar { padding: 10px 12px; }
            .buyer-brand em { display: none; }
            .buyer-main { padding-bottom: 84px; overflow-x: hidden; }
            .buyer-page, .gr-table-wrap, .buyer-shell { overflow-x: hidden; max-width: 100%; }
            .buyer-tabs { display: grid; }
            .gr-table thead { display: none; }
            .gr-table, .gr-table tbody, .gr-table tr, .gr-table td { display: block; width: 100%; }
            .gr-table tr { border: 1px solid var(--border); border-radius: 12px; margin: 0 0 10px; padding: 6px 0; }
            .gr-table td { border: 0; display: flex; justify-content: space-between; gap: 12px; padding: 6px 12px; }
            .gr-table td::before { content: attr(data-label); color: var(--muted); font-size: 11px; }
        }
        .buyer-tabs { display: none; position: fixed; z-index: 40; left: 0; right: 0; bottom: 0; grid-template-columns: repeat(5, 1fr); background: var(--surface, #111); border-top: 1px solid var(--border); padding-bottom: 8px; }
        .buyer-tabs a, .buyer-tabs button { background: none; border: 0; color: var(--muted); font-size: 11px; padding: 10px 0 4px; text-align: center; text-decoration: none; }
        .buyer-tabs .is-active { color: var(--green-light, #b6f27c); }
        .buyer-more { position: fixed; z-index: 39; left: 12px; right: 12px; bottom: 72px; background: var(--panel, #161616); border: 1px solid var(--border); border-radius: 14px; padding: 8px; display: grid; gap: 4px; }
        .buyer-more a, .buyer-more button { text-align: left; background: none; border: 0; color: inherit; padding: 10px 12px; font: inherit; text-decoration: none; }
    </style>
</head>
<body>
@php
    /** @var \App\Models\Buyer|null $buyer */
    $buyer = auth('buyer')->user();
    $nav = [
        ['label' => 'Home', 'route' => 'buyer.home', 'match' => 'buyer.home'],
        ['label' => 'Orders', 'route' => 'buyer.orders', 'match' => 'buyer.orders'],
        ['label' => 'Invoices', 'route' => 'buyer.invoices', 'match' => 'buyer.invoices'],
        ['label' => 'Outstanding', 'route' => 'buyer.outstanding', 'match' => 'buyer.outstanding'],
        ['label' => 'Ledger', 'route' => 'buyer.ledger', 'match' => 'buyer.ledger'],
        ['label' => 'Products', 'route' => 'buyer.products', 'match' => 'buyer.products'],
        ['label' => 'Documents', 'route' => 'buyer.documents', 'match' => 'buyer.documents'],
    ];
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
    class="buyer-shell"
    x-init="$nextTick(() => window.refreshIcons && window.refreshIcons())"
>
    <header class="buyer-topbar">
        <a href="{{ route('buyer.home') }}" class="buyer-brand" wire:navigate>
            <span class="gr-logo">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 8v8L12 21 3.5 16V8L12 3Z" stroke="#111" stroke-width="1.6"/><path d="m12 8 3.8 2.1v4.2L12 16.4 8.2 14.3v-4.2L12 8Z" fill="#111"/></svg>
            </span>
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
            <form method="POST" action="{{ route('buyer.logout') }}" class="buyer-signout">
                @csrf
                <button type="submit" class="gr-btn">Sign out</button>
            </form>
        </div>
    </header>

    <main class="buyer-main">
        {{ $slot }}
    </main>

    <nav class="buyer-tabs" x-data="{ more: false }">
        <a href="{{ route('buyer.home') }}" class="{{ request()->routeIs('buyer.home') ? 'is-active' : '' }}" wire:navigate>Home</a>
        <a href="{{ route('buyer.orders') }}" class="{{ request()->routeIs('buyer.orders', 'buyer.orders.show') ? 'is-active' : '' }}" wire:navigate>Orders</a>
        <a href="{{ route('buyer.orders.create') }}" class="{{ request()->routeIs('buyer.orders.create') ? 'is-active' : '' }}" wire:navigate>New order</a>
        <a href="{{ route('buyer.invoices') }}" class="{{ request()->routeIs('buyer.invoices') ? 'is-active' : '' }}" wire:navigate>Invoices</a>
        <button type="button" x-on:click="more = !more">More</button>
        <div class="buyer-more" x-show="more" x-cloak>
            <a href="{{ route('buyer.outstanding') }}" wire:navigate>Outstanding</a>
            <a href="{{ route('buyer.ledger') }}" wire:navigate>Ledger</a>
            <a href="{{ route('buyer.products') }}" wire:navigate>Products</a>
            <a href="{{ route('buyer.documents') }}" wire:navigate>Documents</a>
            <form method="POST" action="{{ route('buyer.logout') }}">@csrf<button type="submit">Sign out</button></form>
        </div>
    </nav>
</div>
</body>
</html>

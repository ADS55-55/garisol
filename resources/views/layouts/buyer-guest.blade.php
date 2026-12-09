<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Buyer sign in' }} · GARRISOL</title>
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
<body
    class="buyer-guest-body"
    x-data="{
        theme: document.documentElement.getAttribute('data-theme') || 'dark',
        toggleTheme() {
            this.theme = this.theme === 'dark' ? 'light' : 'dark';
            localStorage.setItem('garrisol-theme', this.theme);
            document.documentElement.setAttribute('data-theme', this.theme);
        }
    }"
>
    {{ $slot }}
</body>
</html>

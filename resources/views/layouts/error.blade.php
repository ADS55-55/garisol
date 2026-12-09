<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · GARRISOL</title>
    <script>
        (function () {
            var t = localStorage.getItem('garrisol-theme');
            if (t !== 'light' && t !== 'dark') t = 'dark';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="gr-error-page">
    <div class="gr-error-card">
        <div class="gr-brand" style="justify-content:center;margin-bottom:28px">
            <span class="gr-logo">
                <svg viewBox="0 0 24 24" fill="none" width="18" height="18"><path d="M12 3 20.5 8v8L12 21 3.5 16V8L12 3Z" stroke="#111" stroke-width="1.6"/><path d="m12 8 3.8 2.1v4.2L12 16.4 8.2 14.3v-4.2L12 8Z" fill="#111"/></svg>
            </span>
            GARRISOL
        </div>
        <div class="gr-error-code">@yield('code')</div>
        <h1 class="gr-heading" style="font-size:28px;text-align:center">@yield('title')</h1>
        <p class="gr-subheading" style="text-align:center;max-width:420px;margin:8px auto 24px">@yield('message')</p>
        <div style="display:flex;justify-content:center;gap:10px">
            @yield('action')
        </div>
    </div>
</div>
</body>
</html>

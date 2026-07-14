<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · GARRISOL</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="gr-error-page" data-theme="dark">
    <div class="gr-error-card">
        <div class="gr-brand" style="justify-content:center;margin-bottom:28px">
            <span class="gr-logo">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M12 2 21 7v10l-9 5-9-5V7l9-5Z" stroke="currentColor" stroke-width="1.6" fill="rgba(31,122,76,.15)"/><path d="m12 7 4.5 2.5v5L12 17l-4.5-2.5v-5L12 7Z" fill="#1f7a4c"/></svg>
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

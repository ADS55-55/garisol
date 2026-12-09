<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Deliveries' }} · GARRISOL</title>
    @livewireScriptConfig
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        body { margin: 0; background: #0a0a0a; color: #e9e9e9; font-family: Inter, ui-sans-serif, system-ui, sans-serif; }
        .phone-wrap { min-height: 100vh; display: flex; justify-content: center; background: #0a0a0a; }
        .phone { width: 420px; min-height: 100vh; background: #0f0f0f; display: flex; flex-direction: column; }
        .d-top { padding: 16px 18px 14px; border-bottom: 1px solid #242424; }
        .d-row { display: flex; align-items: center; gap: 10px; }
        .d-avatar { width: 36px; height: 36px; border-radius: 50%; background: #16301f; color: #2ea86a; display: grid; place-items: center; font-weight: 800; }
        .d-muted { color: #8a8a8a; font-size: 12px; }
        .d-sum { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 14px; }
        .d-sum > div { background: #141414; border: 1px solid #242424; border-radius: 11px; padding: 9px 10px; }
        .d-sum strong { font-size: 18px; }
        .d-scr { flex: 1; padding: 14px 16px 88px; }
        .d-card, .d-hit { background: #141414; border: 1px solid #242424; border-radius: 14px; padding: 13px 14px; margin-bottom: 10px; color: inherit; text-align: left; width: 100%; }
        .d-hit { cursor: pointer; }
        .d-chip { display: inline-flex; border-radius: 999px; padding: 2px 8px; font-size: 11px; font-weight: 650; }
        .d-g { background: rgba(46,168,106,.12); color: #2ea86a; }
        .d-a { background: rgba(224,180,58,.12); color: #e0b43a; }
        .d-r { background: rgba(229,72,77,.12); color: #e5484d; }
        .d-b { background: rgba(79,140,255,.12); color: #4f8cff; }
        .d-n { background: #1e1e1e; color: #bdbdbd; }
        .d-tabs { position: fixed; left: 50%; transform: translateX(-50%); bottom: 0; width: 420px; display: grid; grid-template-columns: repeat(3, 1fr); border-top: 1px solid #242424; background: #0f0f0f; }
        .d-tabs button { background: none; border: 0; color: #8a8a8a; padding: 12px 0 14px; font-size: 12px; }
        .d-tabs button.on { color: #2ea86a; }
        .d-btn { display: flex; width: 100%; align-items: center; justify-content: center; gap: 8px; border-radius: 11px; padding: 12px; font-weight: 650; margin-top: 8px; border: 1px solid #2e2e2e; background: #181818; color: #e9e9e9; }
        .d-btn.pri { background: #1f7a4d; border-color: #1f7a4d; color: #fff; }
        .d-btn.blue { background: #1d3a72; border-color: #2b4f95; color: #dbe7ff; }
        .d-btn.red { background: rgba(229,72,77,.12); border-color: rgba(229,72,77,.4); color: #ff8b8e; }
        .d-field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 12px; }
        .d-field label { font-size: 12px; color: #8a8a8a; font-weight: 650; }
        .d-inp { width: 100%; background: #181818; border: 1px solid #2e2e2e; border-radius: 10px; padding: 10px 12px; color: #e9e9e9; }
        .d-note { display: flex; gap: 8px; font-size: 12px; color: #8a8a8a; background: #181818; border: 1px solid #242424; border-radius: 10px; padding: 10px 12px; margin-bottom: 10px; }
        .d-lock { border: 1px dashed #2e2e2e; }
        .d-err { color: #ff8b8e; font-size: 12px; margin-bottom: 8px; }
        @media (max-width: 820px) {
            .phone, .d-tabs { width: 100%; }
            .d-tabs { left: 0; transform: none; }
        }
    </style>
</head>
<body>
<div class="phone-wrap">
    {{ $slot }}
</div>
</body>
</html>

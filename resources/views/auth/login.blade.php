<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in · GARRISOL</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="gr-login">
        <section class="gr-login-panel">
            <div class="gr-login-card">
                <a href="/" class="gr-row" style="color:var(--text);text-decoration:none">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 2 21 7v10l-9 5-9-5V7l9-5Z" stroke="#2e9e63" stroke-width="1.5" fill="rgba(31,122,76,.14)"/>
                        <path d="m12 7 4.5 2.5v5L12 17l-4.5-2.5v-5L12 7Z" fill="#1f7a4c"/>
                    </svg>
                    <span style="font-size:17px;font-weight:700;letter-spacing:.04em">GARRISOL</span>
                </a>

                <h1 class="gr-login-title">Welcome back.</h1>
                <p class="gr-muted" style="margin:0 0 32px;font-size:14px">Sign in to the command console to continue.</p>

                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div style="margin-bottom:18px">
                        <label class="gr-label" for="email">Email address</label>
                        <input class="gr-input" id="email" name="email" type="email" value="{{ old('email', 'admin@garrisol.in') }}" autocomplete="username" autofocus required>
                        @error('email')<div class="gr-error">{{ $message }}</div>@enderror
                    </div>

                    <div style="margin-bottom:16px" x-data="{ visible: false }">
                        <label class="gr-label" for="password">Password</label>
                        <div style="position:relative">
                            <input class="gr-input" id="password" name="password" x-bind:type="visible ? 'text' : 'password'" value="admin123" autocomplete="current-password" required style="padding-right:76px">
                            <button type="button" x-on:click="visible = !visible" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);border:0;background:none;color:var(--muted);font-size:12px;cursor:pointer" x-text="visible ? 'Hide' : 'Show'"></button>
                        </div>
                        @error('password')<div class="gr-error">{{ $message }}</div>@enderror
                    </div>

                    <label class="gr-row gr-muted" style="margin-bottom:24px;font-size:12px;cursor:pointer">
                        <input type="checkbox" name="remember" style="accent-color:var(--green)">
                        Keep me signed in
                    </label>

                    <button class="gr-btn primary" type="submit" style="width:100%;height:42px">Sign in to GARRISOL</button>
                </form>

                <div style="margin-top:22px;padding:12px 14px;border:1px solid var(--border);border-radius:8px;background:var(--sunken);font-size:12px;color:var(--muted)">
                    Demo access: <span class="gr-mono" style="color:var(--text)">admin@garrisol.in</span> · <span class="gr-mono" style="color:var(--text)">admin123</span>
                </div>
            </div>
        </section>

        <section class="gr-login-art" aria-hidden="true">
            <div class="gr-login-orbit"></div>
            <div class="gr-login-orbit gr-login-orbit--slow"></div>
            <div class="gr-login-glow"></div>

            <div class="gr-login-stage">
                <p class="gr-login-eyebrow">Specialty chemicals · Tamil Nadu</p>
                <h2 class="gr-login-stage-title">One console for the full trade.</h2>
                <p class="gr-login-stage-copy">From first mill visit to GST invoice and collection — credit, price, and stock stay under control.</p>

                <ol class="gr-login-spine">
                    <li class="gr-login-spine-step" style="--i:0"><span>01</span>Lead</li>
                    <li class="gr-login-spine-step" style="--i:1"><span>02</span>Onboard</li>
                    <li class="gr-login-spine-step" style="--i:2"><span>03</span>Order</li>
                    <li class="gr-login-spine-step" style="--i:3"><span>04</span>Dispatch</li>
                    <li class="gr-login-spine-step is-accent" style="--i:4"><span>05</span>Collect</li>
                </ol>

                <div class="gr-login-pulse-row">
                    <div class="gr-login-pulse">
                        <span class="gr-login-pulse-dot"></span>
                        Approvals &amp; credit gates
                    </div>
                    <div class="gr-login-pulse">
                        <span class="gr-login-pulse-dot" style="animation-delay:.4s"></span>
                        Batch-tracked stock
                    </div>
                    <div class="gr-login-pulse">
                        <span class="gr-login-pulse-dot" style="animation-delay:.8s"></span>
                        Field CRM for agents
                    </div>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
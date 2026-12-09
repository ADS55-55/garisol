<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in · GARRISOL</title>
    <script>
        (function () {
            var t = localStorage.getItem('garrisol-theme');
            if (t !== 'light' && t !== 'dark') t = 'dark';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    x-data="{
        theme: document.documentElement.getAttribute('data-theme') || 'dark',
        toggleTheme() {
            this.theme = this.theme === 'dark' ? 'light' : 'dark';
            localStorage.setItem('garrisol-theme', this.theme);
            document.documentElement.setAttribute('data-theme', this.theme);
        }
    }"
>
    <main class="gr-login">
        <section class="gr-login-panel">
            <div class="gr-login-card">
                <div class="gr-between">
                    <a href="/" class="gr-row" style="color:var(--text);text-decoration:none">
                        <span class="gr-logo">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 8v8L12 21 3.5 16V8L12 3Z" stroke="#111" stroke-width="1.6"/><path d="m12 8 3.8 2.1v4.2L12 16.4 8.2 14.3v-4.2L12 8Z" fill="#111"/></svg>
                        </span>
                        <span class="gr-brand-copy"><b>GARRISOL</b><small>Specialty chemicals</small></span>
                    </a>
                    <button type="button" class="gr-btn" style="height:36px" x-on:click="toggleTheme()" title="Toggle theme">
                        <span x-show="theme === 'dark'">Light</span>
                        <span x-show="theme === 'light'" x-cloak>Dark</span>
                    </button>
                </div>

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
            <div class="gr-login-dotfield" data-dot-field></div>

            <div class="gr-login-stage">
                <p class="gr-login-eyebrow">Specialty chemicals · Tamil Nadu</p>
                <div class="gr-login-rule"></div>
                <h2 class="gr-login-stage-title">Command the full trade.</h2>
            </div>
        </section>
    </main>
</body>
</html>

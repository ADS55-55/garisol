<section class="buyer-login">
    <div class="buyer-login-card">
        <div class="buyer-login-brand">
            <span class="gr-logo">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3 20.5 8v8L12 21 3.5 16V8L12 3Z" stroke="#111" stroke-width="1.6"/><path d="m12 8 3.8 2.1v4.2L12 16.4 8.2 14.3v-4.2L12 8Z" fill="#111"/></svg>
            </span>
            <div>
                <strong>GARRISOL Buyer</strong>
                <span>Sign in with your customer code</span>
            </div>
            <button type="button" class="gr-btn" style="margin-left:auto;height:36px" x-on:click="toggleTheme()">
                <span x-show="theme === 'dark'">Light</span>
                <span x-show="theme === 'light'" x-cloak>Dark</span>
            </button>
        </div>

        <form wire:submit.prevent="login" class="buyer-login-form">
            <div>
                <label class="gr-label" for="customer_code">Customer code</label>
                <input
                    id="customer_code"
                    class="gr-input"
                    type="text"
                    wire:model="customer_code"
                    autocomplete="username"
                    autofocus
                    required
                    placeholder="GAR/CUST/26-27/0001"
                >
                @error('customer_code') <div class="gr-error">{{ $message }}</div> @enderror
            </div>

            <div>
                <label class="gr-label" for="password">Password</label>
                <input
                    id="password"
                    class="gr-input"
                    type="password"
                    wire:model="password"
                    autocomplete="current-password"
                    required
                >
                @error('password') <div class="gr-error">{{ $message }}</div> @enderror
            </div>

            <label class="gr-row gr-muted" style="font-size:12px;cursor:pointer;gap:8px">
                <input type="checkbox" wire:model="remember" style="accent-color:var(--green)">
                Keep me signed in
            </label>

            <button type="submit" class="gr-btn primary buyer-login-submit" wire:loading.attr="disabled" wire:target="login">
                <span wire:loading.remove wire:target="login">Sign in</span>
                <span wire:loading wire:target="login">Signing in…</span>
            </button>
        </form>

        <p class="buyer-login-foot">Ask your Garrisol sales contact if you need a buyer login.</p>
    </div>
</section>

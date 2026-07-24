<section class="buyer-login">
    <div class="buyer-login-card">
        <div class="buyer-login-brand">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 2 21 7v10l-9 5-9-5V7l9-5Z" stroke="#2e9e63" stroke-width="1.5" fill="rgba(31,122,76,.14)"/>
                <path d="m12 7 4.5 2.5v5L12 17l-4.5-2.5v-5L12 7Z" fill="#1f7a4c"/>
            </svg>
            <div>
                <strong>GARRISOL Buyer</strong>
                <span>Sign in with your customer code</span>
            </div>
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

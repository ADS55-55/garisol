<section class="gr-content buyer-login-manage">
    <div class="blm-head">
        <div>
            <a href="{{ route('crm.customers.show', $customer) }}" class="blm-back" wire:navigate>← Back to {{ $customer->name }}</a>
            <h1 class="gr-heading" style="margin:10px 0 0">
                {{ $customer->hasBuyerLogin() ? 'Manage buyer login' : 'Create customer login' }}
            </h1>
            <p class="gr-subheading" style="margin:8px 0 0">
                {{ $customer->customer_code }} · {{ $customer->name }}
                @if ($customer->hasBuyerLogin())
                    · <span style="color:var(--green-light)">Login live</span>
                @endif
            </p>
        </div>
        <a href="{{ url('/buyer/login') }}" class="gr-btn" target="_blank" rel="noopener">Open /buyer/login</a>
    </div>

    @if ($flash)
        <div class="gr-flash">{{ $flash }}</div>
    @endif

    <div class="blm-grid">
        <div class="blm-card">
            <h2 class="blm-card-title">Credentials</h2>
            <p class="blm-card-copy">
                Share the customer code and password with the mill. They sign in at the buyer portal — no staff sidebar, just their account.
            </p>

            <form wire:submit="save" class="blm-form">
                <div>
                    <label class="gr-label">Customer code (username)</label>
                    <input class="gr-input" type="text" value="{{ $customer->customer_code }}" readonly>
                </div>
                <div>
                    <label class="gr-label">{{ $customer->hasBuyerLogin() ? 'New password' : 'Password' }}</label>
                    <input class="gr-input" type="password" wire:model="password" autocomplete="new-password" required>
                    @error('password') <div class="gr-error">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="gr-label">Confirm password</label>
                    <input class="gr-input" type="password" wire:model="password_confirmation" autocomplete="new-password" required>
                    @error('password_confirmation') <div class="gr-error">{{ $message }}</div> @enderror
                </div>

                <div class="blm-actions">
                    <button type="submit" class="gr-btn primary" wire:loading.attr="disabled">
                        {{ $customer->hasBuyerLogin() ? 'Update password' : 'Save & enable login' }}
                    </button>
                    @if ($customer->hasBuyerLogin())
                        <button type="button" class="gr-btn" wire:click="disableLogin" wire:confirm="Disable buyer login for this customer?">
                            Disable login
                        </button>
                    @endif
                </div>
            </form>
        </div>

        <div class="blm-card">
            <h2 class="blm-card-title">How it works</h2>
            <ol class="blm-steps">
                <li>
                    <strong>Save credentials here</strong>
                    <span>Password is stored securely. Code stays {{ $customer->customer_code }}.</span>
                </li>
                <li>
                    <strong>Share with the customer</strong>
                    <span>Send them the code, password, and {{ url('/buyer/login') }}.</span>
                </li>
                <li>
                    <strong>They place orders</strong>
                    <span>Orders, outstanding, products, and new orders — scoped to this account only.</span>
                </li>
            </ol>

            @if ($customer->buyer_login_enabled_at)
                <div class="blm-meta">
                    <div><span>Enabled</span><strong>{{ $customer->buyer_login_enabled_at->timezone('Asia/Kolkata')->format('d M Y H:i') }}</strong></div>
                    <div><span>Last buyer login</span><strong>{{ $customer->buyer_last_login_at?->timezone('Asia/Kolkata')->format('d M Y H:i') ?? 'Never' }}</strong></div>
                </div>
            @endif
        </div>
    </div>

    <div class="gr-panel" style="margin-top:16px;padding:16px">
        <h2 class="gr-heading" style="font-size:16px">Delivery instructions</h2>
        <textarea class="gr-input" wire:model="deliveryInstructions" rows="3"></textarea>
        <button type="button" class="gr-btn" style="margin-top:8px" wire:click="saveInstructions">Save instructions</button>
        <h2 class="gr-heading" style="font-size:16px;margin-top:18px">Documents to verify</h2>
        @forelse ($uploads as $upload)
            <div style="display:flex;justify-content:space-between;gap:8px;padding:8px 0;border-bottom:1px solid var(--border)">
                <span>{{ $upload->label }} · {{ $upload->status }}</span>
                @if ($upload->status === 'pending')
                    <button type="button" class="gr-btn sm" wire:click="verifyUpload({{ $upload->id }})">Verify</button>
                @endif
            </div>
        @empty
            <p class="gr-muted">No customer uploads.</p>
        @endforelse
    </div>
</section>

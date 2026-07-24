<?php

namespace App\Livewire\Buyer;

use App\Enums\CustomerStatus;
use App\Enums\PaymentReceiptStatus;
use App\Enums\SalesOrderStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.buyer-guest')]
#[Title('Buyer sign in')]
class BuyerLoginPage extends Component
{
    public string $customer_code = '';

    public string $password = '';

    public bool $remember = true;

    public function mount(): void
    {
        if (Auth::guard('buyer')->check()) {
            $this->redirectIntended(default: route('buyer.home'), navigate: false);
        }
    }

    public function login(): void
    {
        $validated = $this->validate([
            'customer_code' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string'],
        ]);

        $code = trim($validated['customer_code']);
        $key = 'buyer-login:'.strtolower($code).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'customer_code' => "Too many attempts. Try again in {$seconds}s.",
            ]);
        }

        $ok = Auth::guard('buyer')->attempt([
            'customer_code' => $code,
            'password' => $validated['password'],
            'buyer_login_enabled' => 1,
            'status' => CustomerStatus::ACTIVE->value,
        ], $this->remember);

        if (! $ok) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'customer_code' => 'Invalid customer code or password.',
            ]);
        }

        /** @var \App\Models\Buyer $buyer */
        $buyer = Auth::guard('buyer')->user();

        if (! $buyer->canAccessPortal()) {
            Auth::guard('buyer')->logout();
            throw ValidationException::withMessages([
                'customer_code' => 'Buyer login is not active for this account.',
            ]);
        }

        RateLimiter::clear($key);
        request()->session()->regenerate();

        $buyer->forceFill(['buyer_last_login_at' => now()])->save();

        // Full reload so the buyer session is applied cleanly (Livewire navigate breaks auth handoff).
        $this->redirect(route('buyer.home'), navigate: false);
    }

    public function render()
    {
        return view('livewire.buyer.login-page');
    }
}

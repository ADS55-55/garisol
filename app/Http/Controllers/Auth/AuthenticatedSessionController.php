<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\AuditService;
use App\Support\Navigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $request->user()?->forceFill(['last_login_at' => now(), 'last_activity_at' => now()])->save();
        if ($user = $request->user()) {
            app(AuditService::class)->log('login', User::class, $user->id, null, ['email' => $user->email], module: 'Users', entityLabel: $user->email);
        }

        $home = route(Navigation::homeRoute($request->user()), absolute: false);

        return redirect()->intended($home);
    }

    public function destroy(Request $request): RedirectResponse
    {
        if ($user = $request->user()) {
            app(AuditService::class)->log('logout', User::class, $user->id, null, ['email' => $user->email], module: 'Users', entityLabel: $user->email);
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureBuyerActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $buyer = Auth::guard('buyer')->user();

        if (! $buyer || ! $buyer->canAccessPortal()) {
            Auth::guard('buyer')->logout();
            $request->session()->regenerateToken();

            return redirect()
                ->route('buyer.login')
                ->withErrors(['customer_code' => 'Buyer login is disabled for this account.']);
        }

        return $next($request);
    }
}

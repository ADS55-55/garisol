<?php

namespace App\Http\Middleware;

use App\Support\Navigation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeliveryStaysInPortal
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        if ($user && Navigation::isDeliveryUser($user) && $request->isMethod('GET')) {
            $path = $request->path();
            $allowed = $path === 'up'
                || $path === 'logout'
                || str_starts_with($path, 'delivery')
                || str_starts_with($path, 'me')
                || str_starts_with($path, 'livewire')
                || str_starts_with($path, 'files/documents')
                || str_starts_with($path, 'build');
            if (! $allowed) {
                return redirect()->route('delivery.home');
            }
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Support\Navigation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! Navigation::isPortalUser($user)) {
            abort(403, 'Portal access is limited to field sales users.');
        }

        return $next($request);
    }
}

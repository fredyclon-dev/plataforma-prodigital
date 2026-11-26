<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSalesAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('sales.login');
        }

        if (! $user->can('access-sales')) {
            abort(403, 'Acceso restringido al equipo comercial de ProDigital.');
        }

        return $next($request);
    }
}

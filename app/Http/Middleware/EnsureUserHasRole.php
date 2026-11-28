<?php

namespace App\Http\Middleware;

use App\Support\SecurityLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        if (! in_array($user->role->value, $roles, true)) {
            SecurityLogger::warning('access.denied', [
                'role' => $user->role->value,
                'required' => implode(',', $roles),
            ]);

            abort(403, 'Anda tidak memiliki akses ke fitur ini.');
        }

        return $next($request);
    }
}

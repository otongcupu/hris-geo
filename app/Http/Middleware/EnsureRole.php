<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roleArgs): Response
    {
        $user = Auth::user();

        // Dukung format "admin,hr" maupun "admin|hr"
        $roles = collect($roleArgs)
            ->flatMap(fn($r) => preg_split('/[|,]/', (string) $r, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn($r) => trim($r))
            ->filter()
            ->values()
            ->all();

        if (!$user || (!empty($roles) && !in_array($user->role, $roles, true))) {
            abort(403, 'Forbidden');
        }

        return $next($request);
    }
}

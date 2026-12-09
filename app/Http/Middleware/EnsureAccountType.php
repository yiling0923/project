<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * account:employee  → only employee accounts (staff, partners)
 * account:client    → only client accounts
 * Employees cannot open client-only pages and clients cannot open employee pages.
 */
class EnsureAccountType
{
    public function handle(Request $request, Closure $next, string $type): Response
    {
        $user = $request->user();
        if (! $user || $user->account_type !== $type) {
            abort(403, 'You do not have permission to view this page.');
        }

        return $next($request);
    }
}

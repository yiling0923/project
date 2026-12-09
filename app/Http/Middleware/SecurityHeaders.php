<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Basic browser protection on every web page (added 2026-11-21 with the login security review):
 *  - X-Frame-Options: other websites cannot show our pages inside an iframe (stops clickjacking on the sign-in page)
 *  - X-Content-Type-Options: the browser must not guess file types
 *  - Referrer-Policy: other websites never see our URLs (a reset link holds a token; the sign-in pages load Google Fonts)
 *  - Strict-Transport-Security: only on https, so the browser keeps using https for this site
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'same-origin');
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}

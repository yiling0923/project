<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every route on staging / live runs over https (user 2026-12-01): when APP_URL starts with https://,
 * a plain http request is sent to the same address on https (301 for GET/HEAD, 308 for forms, so the method is kept).
 * Local (APP_URL http://…) is untouched.
 *
 * Behind Cloudflare the server itself may get plain http from the proxy. A request that a proxy marks as https
 * (X-Forwarded-Proto / CF-Visitor) is not redirected again, so a missing TRUSTED_PROXIES or Cloudflare "Flexible"
 * can never cause a redirect loop. Marking it is harmless: the links the app builds are https either way.
 */
class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! str_starts_with((string) config('app.url'), 'https://') || $this->viaHttps($request)) {
            return $next($request);
        }

        $url = 'https://'.$request->getHttpHost().$request->getRequestUri();

        return redirect()->to($url, in_array($request->getMethod(), ['GET', 'HEAD'], true) ? 301 : 308);
    }

    private function viaHttps(Request $request): bool
    {
        return $request->isSecure()
            || strtolower((string) $request->headers->get('X-Forwarded-Proto')) === 'https'
            || str_contains((string) $request->headers->get('CF-Visitor'), '"https"');
    }
}

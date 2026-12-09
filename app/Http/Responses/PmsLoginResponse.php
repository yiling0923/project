<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Where to go after signing in (with or without 2FA):
 * the page they tried to open first (if their account type may open it), else their home.
 * The sign-in page sends the form with AJAX (JSON): then the answer says where to go ("redirect")
 * and the page goes there itself, so the result is the same as the normal redirect.
 */
class PmsLoginResponse implements LoginResponse, TwoFactorLoginResponse
{
    public function toResponse($request): Response
    {
        $user = $request->user();

        // Only follow the "intended" page when it belongs to this account type's area
        $intended = (string) $request->session()->pull('url.intended', '');
        $path = '/'.ltrim((string) parse_url($intended, PHP_URL_PATH), '/');
        $clientArea = str_starts_with($path, '/portal');
        $shared = str_starts_with($path, '/settings') || str_starts_with($path, '/change-password') || str_starts_with($path, '/req/');   // a shared requirements form link (mock S.after)
        $ok = $intended !== '' && ($shared || ($user->isClient() ? $clientArea : ! $clientArea));
        $target = $ok ? $intended : route($user->homeRoute());

        $request->session()->flash('toast', 'Welcome back, '.strtok($user->name, ' '));

        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false, 'account_type' => $user->account_type, 'home' => route($user->homeRoute()), 'redirect' => $target]);
        }

        return redirect()->to($target);
    }
}

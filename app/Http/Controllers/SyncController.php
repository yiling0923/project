<?php

namespace App\Http\Controllers;

use App\Support\LiveSync;
use App\Support\Waiting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * POST /sync {v, n, idle} (user 2026-11-25; a JSON body, nothing in the address): "anything new?" from every open page (resources/js/pms.js).
 *  - same stamp → {s:1} (one tiny query, nothing else)
 *  - changed    → {v, n, bell, pops, fresh}: the page redraws its lists and the bell number, shows the cards;
 *                 `fresh` = the new notifications: the bell dings and shakes
 *  - idle (no mouse / keys) longer than the session timeout → signed out, {out: login url}. Asking every second must not
 *    keep an unattended page signed in forever (Global Settings › Session timeout).
 */
class SyncController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $me = $request->user();
        $limit = (int) config('session.lifetime') * 60;
        if ($limit > 0 && (int) $request->input('idle', 0) >= $limit) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json(['out' => route('login')]);
        }

        $v = LiveSync::stamp($me);
        if ($request->input('v') === $v) {
            return response()->json(['s' => 1]);
        }
        Waiting::forget();

        return response()->json([
            'v' => $v,
            'n' => LiveSync::lastNote($me),
            'bell' => Waiting::bellCount($me),
            'pops' => LiveSync::pops($me),
            'fresh' => LiveSync::fresh($me, (int) $request->input('n', 0)),
        ]);
    }
}

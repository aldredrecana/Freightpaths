<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

// Signs staff out when FreightPath was closed, so the next person on the same computer
// gets the login page, not the dashboard.
// While a FreightPath tab is open it calls /heartbeat every 30 seconds (layouts/app.blade.php).
// If the session has not been seen for longer than tab_timeout, every tab was closed:
// we sign out on the server and redirect before any page is sent.
class EndClosedSessions
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || $request->is('api/*')) {
            return $next($request);
        }

        $session = $request->session();
        $lastSeen = $session->get('last_seen_at');
        $timeout = (int) config('freightpath.tab_timeout_seconds');

        if ($lastSeen && now()->timestamp - $lastSeen > $timeout) {
            Auth::guard('web')->logout();
            $session->invalidate();
            $session->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'You were signed out because FreightPath was closed.'], 401)
                : redirect()->route('login')->with('status', 'You were signed out because FreightPath was closed. Please sign in again.');
        }

        $session->put('last_seen_at', now()->timestamp);

        return $next($request);
    }
}
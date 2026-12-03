<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// OWASP A02 (Security Misconfiguration): safe browser headers on every response.
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;
        // Don't reveal our PHP version to visitors.
        header_remove('X-Powered-By');
        // Other sites can't put our pages inside an <iframe> (stops clickjacking).
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        // The browser must trust our Content-Type, not guess it (stops MIME sniffing).
        $headers->set('X-Content-Type-Options', 'nosniff');
        // Don't leak full page addresses to other sites.
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // The website never needs the camera or microphone.
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');

        // Signed-in pages are never saved by the browser, so after signing out
        // the Back button can't show the dashboard to the next person.
        if ($request->user()) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        // Only on HTTPS: tell browsers to always use HTTPS for this site for a year.
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
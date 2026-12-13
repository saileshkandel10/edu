<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batch 9 hardening: conservative security headers on every web
 * response. No Content-Security-Policy yet — the pages embed
 * YouTube/Vimeo/Bunny iframes, Google Fonts and Vite assets, so a
 * CSP needs its own tested pass (see LAUNCH-CHECKLIST.md).
 * frame-ancestors 'self' only stops OTHER sites framing us; it does
 * not affect the video iframes we embed.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'self'");
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(), payment=(self)'
        );
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');

        // HSTS only when actually served over HTTPS in production,
        // so local http development is never pinned to https.
        if (app()->environment('production') && $request->isSecure()) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        return $response;
    }
}

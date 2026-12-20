<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// [SK-SEC-021 | 2026-12-20] Halki CSP: sirf wo directives jo inline script/style ya CDN ko nahi chhedte.
// Poori script-src CSP abhi nahi (43 inline script + 132 inline handler; nonce refactor alag kaam).
// form-action JAAN BOOJH KAR NAHI: "Login with Skoolyst" mein login/register form POST ke baad
// /oauth/authorize dusri site par redirect karta hai, aur Chrome form-action ko us redirect par bhi lagata hai.
class AddContentSecurityPolicy
{
    private const POLICY = "object-src 'none'; base-uri 'self'; frame-ancestors 'self'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Agar kisi route ne apni CSP set ki hai to usse na chhedo
        if (! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', self::POLICY);
        }

        return $response;
    }
}

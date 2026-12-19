<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// [SK-SEO-009 | 2026-12-19] Homepage par RFC 8288 Link header (llms.txt, Markdown alternate, sitemap) aur Vary: Accept (HTML/Markdown dono ek URL par)
class AddAgentDiscoveryHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || $request->route()?->getName() !== 'website.home' || ! $response->isSuccessful()) {
            return $response;
        }

        $home = url('/');
        $response->headers->set('Link', implode(', ', [
            '</llms.txt>; rel="describedby"; type="text/plain"',
            '<'.$home.'>; rel="alternate"; type="text/markdown"',
            '</sitemap.xml>; rel="sitemap"; type="application/xml"',
        ]));
        $response->headers->set('Vary', 'Accept', false);

        return $response;
    }
}

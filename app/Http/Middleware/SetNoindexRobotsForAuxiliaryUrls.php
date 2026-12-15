<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * X-Robots-Tag: noindex, nofollow for auxiliary / non-HTML URLs (localized paths).
 *
 * Covers public video comments stubs, dashboard reaction POST targets.
 *
 * [SK-CLEAN-009 | 2026-12-13] Purana naam SetNoindexRobotsForMcqPracticeCheck tha; MCQ module ke jaane ke baad
 * naam ghalat tha, is liye class ka naam badla. Kaam wahi hai (sirf video URLs).
 */
class SetNoindexRobotsForAuxiliaryUrls
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $path = (string) $request->path();

        if (preg_match('#^[^/]+/videos/[^/]+/comments$#', $path)
            || preg_match('#^[^/]+/dashboard/videos/[^/]+/reactions$#', $path)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow', true);
        }

        return $response;
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Captcha-free bot filter for public forms.
 *  - Honeypot: a hidden field that only bots fill  -> silent fake success.
 *  - Time trap: form submitted impossibly fast / token missing or forged.
 * Pair with the <x-spam-guard /> Blade component inside the form.
 */
class RejectSpamBots
{
    public function handle(Request $request, Closure $next): Response
    {
        // [SK-SEC-016 | 2026-12-19] Login shuda user accountable hai (aur uske JSON reply/review requests mein form token nahi hota); bot check sirf guest par.
        if ($request->user()) {
            return $next($request);
        }

        $honeypot = config('spam.honeypot_field');
        $timeField = config('spam.time_field');

        // Honeypot filled => bot. Pretend everything worked so it doesn't adapt.
        if ($request->filled($honeypot)) {
            Log::warning('Spam bot blocked (honeypot)', [
                'ip' => $request->ip(),
                'path' => $request->path(),
                'ua' => substr((string) $request->userAgent(), 0, 120),
            ]);

            // [SK-SEC-016 | 2026-12-19] AJAX form ko bhi jhoota success do taake bot adapt na kare.
            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => 'Thank you.']);
            }

            return redirect()->route('website.home');
        }

        // Time trap
        $renderedAt = null;
        try {
            $renderedAt = (int) decrypt((string) $request->input($timeField));
        } catch (\Throwable $e) {
            $renderedAt = null;
        }

        if (! $renderedAt || (now()->timestamp - $renderedAt) < (int) config('spam.min_seconds', 3)) {
            Log::warning('Spam bot blocked (time trap)', [
                'ip' => $request->ip(),
                'path' => $request->path(),
                'token_ok' => (bool) $renderedAt,
            ]);

            // [SK-SEC-016 | 2026-12-19] AJAX forms (testimonial, contact) ko redirect nahi, 422 JSON chahiye.
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please wait a moment and submit the form again.',
                    'errors' => ['spam' => ['Please wait a moment and submit the form again.']],
                ], 422);
            }

            return back()
                ->withInput($request->except(['password', 'password_confirmation', 'admin_password', 'admin_password_confirmation']))
                ->withErrors(['spam' => 'Please wait a moment and submit the form again.']);
        }

        return $next($request);
    }
}

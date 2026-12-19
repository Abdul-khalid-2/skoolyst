<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * [SK-SEC-020b | 2026-12-19] Sirf YouTube ka asli embed iframe qabool: ek hi <iframe>, andar kuch nahi,
 * src sirf https://www.youtube.com/embed/{11 harf ki id}, aur sirf wo attribute jo YouTube "Share > Embed" deta hai.
 * Purana regex (^<iframe.*</iframe>$) iframe ke beech script aur onload/srcdoc jaisi cheezein bhi guzar deta tha.
 */
class YouTubeEmbed implements ValidationRule
{
    private const ALLOWED_ATTRS = [
        'src', 'width', 'height', 'title', 'frameborder', 'allow', 'allowfullscreen', 'referrerpolicy', 'loading',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $message = 'The :attribute must be a single YouTube embed iframe (YouTube > Share > Embed).';

        if (! is_string($value)) {
            $fail($message);
            return;
        }

        // Ek hi iframe, andar khali; attributes sab ke sab quote wale (ya allowfullscreen jaisa bina value)
        if (! preg_match('/^\s*<iframe((?:\s+[a-z][a-z-]*(?:\s*=\s*(?:"[^"<>]*"|\'[^\'<>]*\'))?)+)\s*>\s*<\/iframe>\s*$/i', $value, $m)) {
            $fail($message);
            return;
        }

        preg_match_all('/([a-z][a-z-]*)(?:\s*=\s*(?:"([^"<>]*)"|\'([^\'<>]*)\'))?/i', $m[1], $pairs, PREG_SET_ORDER);

        $src = null;
        foreach ($pairs as $pair) {
            $name = strtolower($pair[1]);

            if (! in_array($name, self::ALLOWED_ATTRS, true)) {
                $fail($message);
                return;
            }

            if ($name === 'src') {
                $src = ($pair[2] ?? '') !== '' ? $pair[2] : ($pair[3] ?? '');
            }
        }

        // src: https://www.youtube.com/embed/ID aur optional ?query (YouTube ?si=... deta hai)
        if ($src === null || ! preg_match('#^https://www\.youtube\.com/embed/[A-Za-z0-9_-]{11}(?:\?[A-Za-z0-9_=&;.%-]*)?$#', $src)) {
            $fail($message);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\AdService;
use Illuminate\Http\Request;

class AdController extends Controller
{
    public function __construct(private AdService $ads)
    {
    }

    /**
     * Server-side click redirect: records the click against the ad engine,
     * then sends the visitor on to the advertiser's URL. The click_url is
     * never rendered directly in Blade — it's always re-resolved here from
     * a fresh getAd() call, sanitized, and only then redirected to.
     */
    public function click(string $placement)
    {
        $ad = $this->ads->getAd($placement);
        $url = $ad ? $this->ads->sanitizeClickUrl($ad['click_url'] ?? $ad['url'] ?? null) : null;

        if (!$url) {
            return redirect()->route('website.home');
        }

        $placementCode = $this->ads->placementCode($placement);
        if ($placementCode) {
            $this->ads->trackClick($placementCode);
        }

        return redirect()->away($url);
    }
}

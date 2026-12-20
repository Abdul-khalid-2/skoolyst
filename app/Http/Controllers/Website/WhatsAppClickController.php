<?php

namespace App\Http\Controllers\Website;

use App\Enums\ActiveStatus;
use App\Enums\SchoolVisibility;
use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Support\Facades\DB;

// [SK-FEAT-002 | 2026-12-20] school ke WhatsApp button ka click ginna (sirf ek counter). Public, guest ke liye: koi login/policy nahi, sirf slug aata hai.
class WhatsAppClickController extends Controller
{
    public function store(string $slug)
    {
        // Sirf wahi school jo public page par dikhta hai aur jis ka WhatsApp number likha hai; baqi sab 404
        $school = School::where('slug', $slug)
            ->where('status', ActiveStatus::Active)
            ->where('visibility', SchoolVisibility::Public)
            ->published()
            ->whereNotNull('whatsapp_number')
            ->first(['id']);

        abort_if($school === null, 404);

        // DB::table se: Eloquent increment `updated_at` bhi badal deta (sitemap/lastmod par asar), yahan sirf ginti barhni chahiye
        DB::table('schools')->where('id', $school->id)->increment('whatsapp_clicks');

        return response()->noContent();
    }
}

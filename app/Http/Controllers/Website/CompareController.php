<?php

namespace App\Http\Controllers\Website;

use App\Enums\ActiveStatus;
use App\Enums\SchoolVisibility;
use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\Request;

class CompareController extends Controller
{
    // [SK-FEAT-001 | 2026-12-20] ek compare mein zyada se zyada itne schools (UI aur server dono yahi limit use karte hain)
    public const MAX_SCHOOLS = 4;

    public function index(Request $request)
    {
        $requestedUuids = collect(explode(',', (string) $request->get('schools')))
            ->map(fn ($uuid) => trim($uuid))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $selectedSchools = collect();

        // [SK-FEAT-001 | 2026-12-20] 4 se zyada schools: chupke se pehle 4 nahi lete, error dikhate hain (DB query se pehle hi rok dete hain)
        $tooManySchools = $requestedUuids->count() > self::MAX_SCHOOLS;

        if (! $tooManySchools && $requestedUuids->count() >= 2) {
            $selectedSchools = School::with(['curriculums', 'features', 'reviews'])
                ->where('status', ActiveStatus::Active)
                ->where('visibility', SchoolVisibility::Public)
                ->published()
                ->whereIn('uuid', $requestedUuids)
                ->get()
                ->sortBy(fn ($school) => $requestedUuids->search($school->uuid))
                ->values();
        }

        $allSchools = School::where('status', ActiveStatus::Active)
            ->where('visibility', SchoolVisibility::Public)
            ->published()
            ->orderBy('name')
            ->get(['uuid', 'name', 'city']);

        $isValidComparison = $selectedSchools->count() >= 2;

        $canonicalUuids = $isValidComparison
            ? $selectedSchools->pluck('uuid')->sort()->values()
            : collect();

        $canonicalUrl = $isValidComparison
            ? route('compare.index', ['schools' => $canonicalUuids->implode(',')])
            : route('compare.index');

        $response = response()->view('website.compare', [
            'allSchools' => $allSchools,
            'maxSchools' => self::MAX_SCHOOLS,
            'tooManySchools' => $tooManySchools,
            'selectedSchools' => $selectedSchools,
            'isValidComparison' => $isValidComparison,
            'canonicalUrl' => $canonicalUrl,
            'pageSetsOwnMeta' => true,
            'pageSetsOwnCanonical' => true,
        ]);

        return $tooManySchools ? $response->setStatusCode(422) : $response;
    }
}

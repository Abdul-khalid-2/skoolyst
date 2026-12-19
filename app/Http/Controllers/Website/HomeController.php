<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Services\HomeService;
use App\Support\HomeMarkdown;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    protected $homeService;

    public function __construct(HomeService $homeService)
    {
        $this->homeService = $homeService;
    }

    public function home(Request $request)
    {
        $data = $this->homeService->getHomePage();

        // [SK-SEO-009 | 2026-12-19] AI agents jo Accept: text/markdown bhejte hain unhe Markdown (browser ka Accept text/html pehle hota hai, to HTML hi milta hai)
        if ($request->prefers(['text/html', 'text/markdown']) === 'text/markdown') {
            return response(
                HomeMarkdown::render($data['schools'], $data['cities'], $data['curriculums']),
                200,
                ['Content-Type' => 'text/markdown; charset=utf-8']
            );
        }

        return view('website.home', [
            'schools' => $data['schools'],
            'curriculums' => $data['curriculums'],
            'cities' => $data['cities'],
            'schoolGenderTypes' => $data['schoolGenderTypes'],
            'schoolOwnershipTypes' => $data['schoolOwnershipTypes'],
            'testimonials' => $data['testimonials'],
            // Home pushes its own <title>/description/OG via @push('meta');
            // tell the layout not to also emit the default duplicates.
            'pageSetsOwnMeta' => true,
        ]);
    }

    public function search(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'location' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', 'string', 'max:50'],
            'ownership' => ['nullable', 'string', 'max:50'],
            'curriculum' => ['nullable', 'string', 'max:50'],
        ]);

        $filters = [
            'search' => $validated['search'] ?? null,
            'location' => $validated['location'] ?? null,
            'type' => $validated['type'] ?? null,
            'ownership' => $validated['ownership'] ?? null,
            'curriculum' => $validated['curriculum'] ?? null,
        ];

        return response()->json($this->homeService->searchSchools($filters));
    }

    /**
     * Typeahead / live search for homepage (max 6 results, same filters as /search).
     */
    public function searchSuggest(Request $request)
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
            'location' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', 'string', 'max:50'],
            'ownership' => ['nullable', 'string', 'max:50'],
            'curriculum' => ['nullable', 'string', 'max:50'],
        ]);

        $filters = [
            'location' => $validated['location'] ?? null,
            'type' => $validated['type'] ?? null,
            'ownership' => $validated['ownership'] ?? null,
            'curriculum' => $validated['curriculum'] ?? null,
        ];

        return response()->json(
            $this->homeService->searchSchoolsSuggest($filters, $validated['q'], 6)
        );
    }

    public function howItWorks()
    {
        $response = $this->homeService->getHowItWorksPage();
        return view('website.how_it_works', $response['data']);
    }
}

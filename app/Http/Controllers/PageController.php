<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Event;
use App\Models\School;
use App\Services\ImageWebpService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class PageController extends Controller
{
    /**
     * Display the form builder page
     */
    public function index($id)
    {
        $event = Event::with('school')->find($id);

        if (!$event) {
            return redirect()->route('dashboard')->with('error', 'Event not found.');
        }

        // [SK-SEC-014 | 2026-12-19] Event apne school ka ho (EventPolicy), warna 403; null school_id wala school-admin bhi 403
        Gate::authorize('view', $event);

        $school_uuid = $event->school->uuid;
        $user = auth()->user();

        $query = Page::with(['school', 'event'])
            ->where('event_id', $id);

        // [SK-SEC-014 | 2026-12-19] school-admin ko sirf apne school ke pages (super-admin ko sab)
        if (!$user->hasRole('super-admin')) {
            $query->where('school_id', $user->school_id);
        }
        $pages = $query->latest()->paginate(10);
        return view('dashboard.events.advertisements', compact('pages', 'id', 'school_uuid'));
    }

    /**
     * Show the form for creating a new page
     */
    public function create(string $school_uuid, $event_id)
    {
        $event = Event::with('school')->findOrFail($event_id);

        // [SK-SEC-014 | 2026-12-19] doosre school ke event par page banane ka form nahi
        Gate::authorize('update', $event);

        return view('dashboard.events.advertisement_template', compact('event'));
    }

    /**
     * Store a newly created page
     */
    public function store(Request $request, ImageWebpService $imageWebp)
    {
        // [SK-SEC-014 | 2026-12-19] pehle school_id check aur Gate (try/catch se pehle, 403 ke liye), phir baqi validation
        $schoolValidator = Validator::make($request->all(), ['school_id' => 'required|exists:schools,id']);
        if ($schoolValidator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $schoolValidator->errors()
            ], 422);
        }
        Gate::authorize('update', School::findOrFail($request->school_id));

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            // [SK-SEC-014 | 2026-12-19] event usi school ka ho
            'event_id' => ['required', Rule::exists('events', 'id')->where('school_id', $request->school_id)],
            'school_id' => 'required|exists:schools,id',
            'form_data' => 'required|json',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $formData = json_decode($request->form_data, true);

            // Process images from base64 to file storage
            $processedData = $this->processImages($formData, $request->school_id, $imageWebp);

            // Extract individual element data for separate columns
            $elementData = $this->extractElementData($processedData);

            // Generate unique slug
            $slug = $this->generateUniqueSlug($request->name);

            $page = Page::create([
                'uuid' => Str::uuid(),
                'school_id' => $request->school_id,
                'event_id' => $request->event_id,
                'name' => $request->name,
                'description' => $request->description,
                'slug' => $slug,
                'structure' => $processedData,
                'title' => $elementData['titles'] ?? null,
                'banner' => $elementData['banners'] ?? null,
                'image' => $elementData['images'] ?? null,
                'rich_text' => $elementData['rich_texts'] ?? null,
                'text_left_image_right' => $elementData['text_left_image_right'] ?? null,
                'custom_html' => $elementData['custom_htmls'] ?? null,
                'canvas_elements' => $elementData['canvas_elements'] ?? null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Page created successfully!',
                'page_id' => $page->id,
                'slug' => $page->slug,
                'redirect_url' => route('pages.show', [$page->slug, $page->uuid])
            ]);
        } catch (\Exception $e) {
            // [SK-SEC-014 | 2026-12-19] Exception ka matn user ko nahi, sirf log mein
            Log::error('Page store failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create page'
            ], 500);
        }
    }

    /**
     * Display the specified page
     */
    public function show($slug, string $page_uuid)
    {
        $page = Page::where('slug', $slug)->where('uuid', $page_uuid)->firstOrFail();

        // [SK-SEC-014 | 2026-12-19] dashboard preview: school-admin sirf apne school ka page (public view alag controller se hai)
        Gate::authorize('view', $page);

        // Prepare data for display - convert image paths to URLs
        $page->structure = $this->prepareForDisplay($page->structure);

        return view('dashboard.events.advertisement_show', compact('page'));
    }

    /**
     * Show the form for editing the specified page
     */
    public function edit($id)
    {
        $user = auth()->user();
        $page = Page::with(['school', 'event'])->findOrFail($id);

        // [SK-SEC-014 | 2026-12-19] Policy
        Gate::authorize('update', $page);

        $events = Event::where('school_id', $page->school_id)->get();

        // Prepare structure for editing
        if (!$page->structure) {
            $page->structure = ['elements' => []];
        } else {
            $page->structure = $this->prepareForDisplay($page->structure);
        }

        return view('dashboard.events.advertisements_edit', compact('page', 'events'));
    }

    // Update existing page
    public function update(Request $request, $id, ImageWebpService $imageWebp)
    {
        // [SK-SEC-014 | 2026-12-19] page pehle, Gate try/catch aur validation se pehle (pehle findOrFail try ke andar tha, missing page par 500)
        $page = Page::findOrFail($id);
        Gate::authorize('update', $page);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            // [SK-SEC-014 | 2026-12-19] event usi school ka ho jis school ka page hai
            'event_id' => ['nullable', Rule::exists('events', 'id')->where('school_id', $page->school_id)],
            'form_data' => 'required|json',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $formData = json_decode($request->form_data, true);

            // Process images from base64 to file storage
            $processedData = $this->processImages($formData, $page->school_id, $imageWebp);

            // Extract individual element data for separate columns
            $elementData = $this->extractElementData($processedData);

            // Keep same slug or regenerate if name changed
            $slug = $page->slug;
            if ($page->name !== $request->name) {
                $slug = $this->generateUniqueSlug($request->name, $page->id);
            }

            $page->update([
                'name' => $request->name,
                'description' => $request->description,
                'event_id' => $request->event_id,
                'slug' => $slug,
                'structure' => $processedData,
                'title' => $elementData['titles'] ?? null,
                'banner' => $elementData['banners'] ?? null,
                'image' => $elementData['images'] ?? null,
                'rich_text' => $elementData['rich_texts'] ?? null,
                'text_left_image_right' => $elementData['text_left_image_right'] ?? null,
                'custom_html' => $elementData['custom_htmls'] ?? null,
                'canvas_elements' => $elementData['canvas_elements'] ?? null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Page updated successfully!',
                'page_id' => $page->id,
                'slug' => $page->slug,
                'redirect_url' => route('pages.show', [$page->slug, $page->uuid])
            ]);
        } catch (\Exception $e) {
            Log::error('Page update failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update page'
            ], 500);
        }
    }

    /**
     * Remove the specified page
     */
    public function destroy($id)
    {
        // [SK-SEC-014 | 2026-12-19] page + Gate try/catch se pehle (403 ke liye)
        $page = Page::findOrFail($id);
        Gate::authorize('delete', $page);

        try {
            // Delete associated images from storage
            $this->deletePageImages($page);

            $page->delete();
            return redirect()->back()->with('success', 'Page deleted successfully!');
        } catch (\Exception $e) {
            Log::error('Page destroy failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete page'
            ], 500);
        }
    }

    /**
     * Extract individual element data from form data for separate columns
     */
    private function extractElementData($formData)
    {
        $elementData = [
            'titles' => [],
            'banners' => [],
            'images' => [],
            'rich_texts' => [],
            'text_left_image_right' => [],
            'custom_htmls' => [], // This was missing the 's' at the end
            'canvas_elements' => []
        ];

        if (isset($formData['elements']) && is_array($formData['elements'])) {
            foreach ($formData['elements'] as $element) {
                $type = $element['type'] ?? null;
                $content = $element['content'] ?? [];
                $position = $element['position'] ?? 0;

                $elementInfo = [
                    'id' => $element['id'] ?? uniqid(),
                    'type' => $type,
                    'content' => $content,
                    'position' => $position,
                    'created_at' => now()->toISOString()
                ];

                // Map element types to database columns
                switch ($type) {
                    case 'heading':
                        $elementData['titles'][] = $elementInfo;
                        break;
                    case 'banner':
                        $elementData['banners'][] = $elementInfo;
                        break;
                    case 'image':
                        $elementData['images'][] = $elementInfo;
                        break;
                    case 'text':
                        $elementData['rich_texts'][] = $elementInfo;
                        break;
                    case 'columns':
                        $elementData['text_left_image_right'][] = $elementInfo;
                        break;
                    case 'custom_html': // Add this case for custom HTML
                        $elementData['custom_htmls'][] = $elementInfo;
                        break;
                        // Add more type mappings as needed
                }

                // Always add to canvas_elements for general storage
                $elementData['canvas_elements'][] = $elementInfo;
            }
        }

        return $elementData;
    }

    /**
     * Process images from base64 to file storage
     */
    private function processImages($data, $schoolId, ImageWebpService $imageWebp)
    {
        if (!isset($data['elements']) || !is_array($data['elements'])) {
            return $data;
        }

        $school = School::find($schoolId);
        if (!$school) {
            return $data;
        }

        $folderName = Str::slug($school->name);
        $processedImages = [];

        foreach ($data['elements'] as &$element) {
            if (in_array($element['type'], ['image', 'banner'])) {
                if (isset($element['content']['src']) && $this->isBase64Image($element['content']['src'])) {
                    $filePath = $this->saveBase64Image($element['content']['src'], $folderName, $imageWebp);
                    if ($filePath) {
                        $processedImages[$element['content']['src']] = $filePath;
                        $element['content']['src'] = $filePath;
                    }
                }
            }

            // Process HTML content for base64 images
            foreach ($element['content'] as $key => &$value) {
                if (is_string($value) && $this->containsBase64Image($value)) {
                    $value = $this->processHtmlImages($value, $folderName, $processedImages, $imageWebp);
                }
            }
        }

        return $data;
    }

    /**
     * Check if string is a base64 image
     */
    private function isBase64Image($string)
    {
        if (!is_string($string)) return false;

        return strpos($string, 'data:image/') === 0 && strpos($string, 'base64,') !== false;
    }

    /**
     * Save base64 image to storage
     */
    private function saveBase64Image($base64Image, $folderName, ImageWebpService $imageWebp)
    {
        return $imageWebp->putDataUriAsWebp('website', $base64Image, "school/{$folderName}/page/images");
    }

    /**
     * Process HTML content and replace base64 images
     */
    private function processHtmlImages($html, $folderName, &$processedImages, ImageWebpService $imageWebp)
    {
        preg_match_all('/src="(data:image\/[^"]+)"/', $html, $matches);

        if (empty($matches[1])) {
            return $html;
        }

        foreach ($matches[1] as $base64Image) {
            if ($this->isBase64Image($base64Image)) {
                if (isset($processedImages[$base64Image])) {
                    $html = str_replace($base64Image, $processedImages[$base64Image], $html);
                } else {
                    $imagePath = $this->saveBase64Image($base64Image, $folderName, $imageWebp);
                    if ($imagePath) {
                        $processedImages[$base64Image] = $imagePath;
                        $html = str_replace($base64Image, $imagePath, $html);
                    }
                }
            }
        }

        return $html;
    }

    /**
     * Check if HTML contains base64 images
     */
    private function containsBase64Image($html)
    {
        return is_string($html) && strpos($html, 'data:image/') !== false;
    }


    // ==========================

    /**
     * Prepare data for display by converting image paths to URLs
     */
    private function prepareForDisplay($structure)
    {
        if (!isset($structure['elements']) || !is_array($structure['elements'])) {
            return $structure;
        }

        foreach ($structure['elements'] as &$element) {
            if (isset($element['content'])) {
                // Convert image paths to URLs
                if (isset($element['content']['src']) && is_string($element['content']['src'])) {
                    $element['content']['src'] = $this->getCorrectImageUrl($element['content']['src']);
                }

                // Process HTML content for image paths
                foreach ($element['content'] as $key => &$value) {
                    if (is_string($value)) {
                        $value = $this->convertImagePathsToUrls($value);
                    }
                }
            }
        }

        return $structure;
    }

    /**
     * Get correct image URL with proper domain and path
     */
    private function getCorrectImageUrl($path)
    {
        // If it's already a full URL, return as is
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        // If it's a storage path (starts with school/), convert to proper URL
        if (strpos($path, 'school/') === 0) {
            // Use the asset helper with the correct path
            return asset('website/' . $path);
        }

        // For any other case, try to generate URL from storage
        try {
            return Storage::disk('website')->url($path);
        } catch (\Exception $e) {
            // Fallback: try to construct URL manually
            return url('storage/' . $path);
        }
    }

    /**
     * Convert storage paths to URLs in HTML content
     */
    private function convertImagePathsToUrls($content)
    {
        if (empty($content) || !is_string($content)) {
            return $content;
        }

        // Replace image paths in src attributes for school/ paths
        $content = preg_replace_callback(
            '/src=(["\'])(school\/[^\1]+?\.(jpg|jpeg|png|gif|webp))\1/i',
            function ($matches) {
                return 'src=' . $matches[1] . $this->getCorrectImageUrl($matches[2]) . $matches[1];
            },
            $content
        );

        return $content;
    }

    // ==========================






    /**
     * Get image URL from storage path
     */
    private function getImageUrl($path)
    {
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        if (strpos($path, 'school/') === 0) {
            return Storage::disk('website')->url($path);
        }

        return $path;
    }

    /**
     * Generate unique slug for page
     */
    private function generateUniqueSlug($name, $excludeId = null)
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $counter = 1;

        $query = Page::where('slug', $slug);
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        while ($query->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
            $query = Page::where('slug', $slug);
            if ($excludeId) {
                $query->where('id', '!=', $excludeId);
            }
        }

        return $slug;
    }

    /**
     * Delete images associated with a page
     */
    private function deletePageImages($page)
    {
        try {
            // Delete images from structure
            if (isset($page->structure['elements']) && is_array($page->structure['elements'])) {
                foreach ($page->structure['elements'] as $element) {
                    if (
                        isset($element['content']['src']) &&
                        strpos($element['content']['src'], 'school/') === 0
                    ) {
                        Storage::disk('website')->delete($element['content']['src']);
                    }
                }
            }

            // Delete images from individual columns
            $imageColumns = ['banner', 'image', 'text_left_image_right'];
            foreach ($imageColumns as $column) {
                if ($page->$column && is_array($page->$column)) {
                    foreach ($page->$column as $item) {
                        if (
                            isset($item['content']['src']) &&
                            strpos($item['content']['src'], 'school/') === 0
                        ) {
                            Storage::disk('website')->delete($item['content']['src']);
                        }
                    }
                }
            }
        } catch (\Exception $e) {

            return null;
        }
    }

    /**
     * Duplicate a page
     */
    public function duplicate($id)
    {
        // [SK-SEC-014 | 2026-12-19] is method ka route abhi nahi hai; agar kabhi khula to Policy pehle se lagi hai
        $originalPage = Page::findOrFail($id);
        Gate::authorize('update', $originalPage);

        try {
            $newPage = $originalPage->replicate();
            $newPage->name = $originalPage->name . ' - Copy';
            $newPage->slug = $this->generateUniqueSlug($newPage->name);
            $newPage->uuid = Str::uuid();
            $newPage->created_at = now();
            $newPage->updated_at = now();

            $newPage->save();

            return response()->json([
                'success' => true,
                'message' => 'Page duplicated successfully!',
                'redirect_url' => route('pages.edit', $newPage->id)
            ]);
        } catch (\Exception $e) {
            Log::error('Page duplicate failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to duplicate page'
            ], 500);
        }
    }

    /**
     * Get pages by event (API endpoint)
     */
    public function getByEvent($eventId)
    {
        // [SK-SEC-014 | 2026-12-19] is method ka bhi route abhi nahi hai; agar kabhi khula to Event ka Gate pehle se hai
        Gate::authorize('view', Event::findOrFail($eventId));

        try {
            $pages = Page::where('event_id', $eventId)
                ->select('id', 'name', 'slug', 'created_at')
                ->latest()
                ->get();

            return response()->json([
                'success' => true,
                'pages' => $pages
            ]);
        } catch (\Exception $e) {
            Log::error('Page getByEvent failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch pages'
            ], 500);
        }
    }
}

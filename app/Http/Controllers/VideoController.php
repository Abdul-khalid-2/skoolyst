<?php

namespace App\Http\Controllers;

use App\Models\Video;
use App\Models\VideoCategory;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class VideoController extends Controller
{
    public function index(Request $request)
    {
        // [SK-SEC-012 | 2026-12-18] school_id null wala school-admin ab 403 (pehle null school wali videos dekh sakta tha)
        Gate::authorize('viewAny', Video::class);

        $query = Video::with(['category', 'user', 'school'])
            ->published()
            ->approved();

        // Apply role-based filters
        $user = auth()->user();

        if ($user->hasRole('school-admin')) {
            // School admin can only see videos from their school
            $query->where('school_id', $user->school_id);
        } elseif (!$user->hasRole('super-admin')) {
            // For other roles (like regular users), only show their own videos
            $query->where('user_id', $user->id);
        }

        // Super-admin sees all videos (no additional filter)

        // Apply filters
        if ($request->has('category') && $request->category != 'all') {
            $query->byCategory($request->category);
        }

        if ($request->has('school') && $request->school != 'all') {
            $query->bySchool($request->school);
        }

        if ($request->has('filter')) {
            switch ($request->filter) {
                case 'featured':
                    $query->featured();
                    break;
                case 'popular':
                    $query->popular();
                    break;
                case 'recent':
                    $query->recent();
                    break;
            }
        }

        // Add search functionality
        if ($request->has('search') && !empty($request->search)) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'like', "%{$searchTerm}%")
                    ->orWhere('description', 'like', "%{$searchTerm}%");
            });
        }

        $videos = $query->paginate(12);
        $categories = VideoCategory::where('status', 'active')->get();

        // Get schools based on role
        if ($user->hasRole('super-admin')) {
            $schools = School::where('status', 'active')->get();
        } elseif ($user->hasRole('school-admin')) {
            $schools = School::where('id', $user->school_id)->where('status', 'active')->get();
        } else {
            // Regular users see videos from all active schools
            $schools = School::where('status', 'active')->get();
        }

        // Calculate statistics based on role
        $statsQuery = Video::published()->approved();

        if ($user->hasRole('school-admin')) {
            $statsQuery->where('school_id', $user->school_id);
        } elseif (!$user->hasRole('super-admin')) {
            $statsQuery->where('user_id', $user->id);
        }

        $totalViews = $statsQuery->sum('views');
        $featuredCount = $statsQuery->featured()->count();
        $myVideosCount = Video::where('user_id', $user->id)->count();

        return view('dashboard.videos.index', compact(
            'videos',
            'categories',
            'schools',
            'totalViews',
            'featuredCount',
            'myVideosCount'
        ));
    }

    public function show($slug)
    {
        $user = auth()->user();
        $video = Video::with(['category', 'user', 'school', 'comments.user', 'comments.replies.user'])
            ->where('slug', $slug)
            ->published()
            ->approved()
            ->firstOrFail();

        // [SK-SEC-012 | 2026-12-18] Policy: school-admin sirf apne school ki video dekh sakta hai
        Gate::authorize('view', $video);

        // Increment views
        // $video->increment('views');

        // Get related videos
        $relatedQuery = Video::where('category_id', $video->category_id)
            ->where('id', '!=', $video->id)
            ->published()
            ->approved();

        if ($user->hasRole('school-admin')) {
            $relatedQuery->where('school_id', $user->school_id);
        } elseif (!$user->hasRole('super-admin')) {
            $relatedQuery->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('visibility', 'public');
            });
        }

        $relatedVideos = $relatedQuery
            ->with(['category', 'user', 'school'])
            ->limit(6)
            ->get();

        return view('dashboard.videos.show', compact('video', 'relatedVideos'));
    }

    public function create()
    {
        // [SK-SEC-012 | 2026-12-18] null school wala school-admin 403
        Gate::authorize('create', Video::class);

        $user = auth()->user();
        $categories = VideoCategory::where('status', 'active')->get();

        // Get schools based on role
        if ($user->hasRole('super-admin')) {
            $schools = School::where('status', 'active')->get();
        } elseif ($user->hasRole('school-admin')) {
            // School admin can only upload to their school
            $schools = School::where('id', $user->school_id)->where('status', 'active')->get();
        } else {
            // Regular users can upload without a school association
            $schools = School::where('status', 'active')->get();
        }

        return view('dashboard.videos.create', compact('categories', 'schools'));
    }

    public function store(Request $request)
    {
        // [SK-SEC-012 | 2026-12-18] null school wala school-admin 403
        Gate::authorize('create', Video::class);

        $user = auth()->user();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            // [SK-SEC-020b | 2026-12-19] Pehle sirf `^<iframe.*</iframe>$` tha (beech mein script/onload guzar jata tha); ab sirf asli YouTube iframe
            'embed_video_link' => ['required', new \App\Rules\YouTubeEmbed()],
            'category_id' => 'nullable|exists:video_categories,id',
            // [SK-SEC-012 | 2026-12-18] super-admin ke liye school_id (pehle validate hi nahi hota tha); school-admin ka neeche apne school par override
            'school_id' => 'nullable|exists:schools,id',
            'is_featured' => 'boolean',
            'status' => 'in:draft,published,private',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string',
        ]);

        // Apply role-based restrictions
        if ($user->hasRole('school-admin')) {
            // School admin can only upload to their school
            $validated['school_id'] = $user->school_id;
        }

        // [SK-SEC-012 | 2026-12-18] is_featured sirf super-admin
        if (!Gate::allows('feature', Video::class)) {
            unset($validated['is_featured']);
        }

        // dd($validated);
        $validated['user_id'] = $user->id;
        $validated['published_at'] = $request->status === 'published' ? now() : null;
        $validated['slug'] = Str::slug($request->title) . '-' . Str::random(6);

        // Set default visibility based on role
        $validated['visibility'] = 'public'; // Default, can be changed if needed

        $video = Video::create($validated);

        return redirect()->route('admin.videos.show', $video->slug)
            ->with('success', 'Video uploaded successfully!');
    }

    public function edit(Video $video)
    {
        // [SK-SEC-012 | 2026-12-18] Policy: school-admin sirf apne school ki video (apni purani doosre school ki bhi nahi)
        Gate::authorize('update', $video);

        $user = auth()->user();

        $categories = VideoCategory::where('status', 'active')->get();

        // Get schools based on role
        if ($user->hasRole('super-admin')) {
            $schools = School::where('status', 'active')->get();
        } elseif ($user->hasRole('school-admin')) {
            $schools = School::where('id', $user->school_id)->where('status', 'active')->get();
        } else {
            // Regular users
            $schools = School::where('status', 'active')->get();
        }

        return view('dashboard.videos.edit', compact('video', 'categories', 'schools'));
    }

    public function update(Request $request, Video $video)
    {
        // [SK-SEC-012 | 2026-12-18] Policy: pehle sirf commented-out Gate tha
        Gate::authorize('update', $video);

        $user = auth()->user();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            // [SK-SEC-020b | 2026-12-19] Pehle sirf `^<iframe.*</iframe>$` tha (beech mein script/onload guzar jata tha); ab sirf asli YouTube iframe
            'embed_video_link' => ['required', new \App\Rules\YouTubeEmbed()],
            'category_id' => 'nullable|exists:video_categories,id',
            'school_id' => 'nullable|exists:schools,id',
            'is_featured' => 'boolean',
            'status' => 'in:draft,published,private',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string',
        ]);

        // Apply role-based restrictions for school_id
        if ($user->hasRole('school-admin')) {
            // School admin can only update school_id to their school
            $validated['school_id'] = $user->school_id;
        }

        // [SK-SEC-012 | 2026-12-18] is_featured sirf super-admin
        if (!Gate::allows('feature', Video::class)) {
            unset($validated['is_featured']);
        }

        if ($video->status === 'draft' && $request->status === 'published') {
            $validated['published_at'] = now();
        }

        $video->update($validated);

        return redirect()->route('admin.videos.show', $video->slug)
            ->with('success', 'Video updated successfully!');
    }

    public function destroy(Video $video)
    {
        // [SK-SEC-012 | 2026-12-18] Policy: pehle sirf commented-out Gate tha
        Gate::authorize('delete', $video);

        $video->delete();

        return redirect()->route('admin.videos.index')
            ->with('success', 'Video deleted successfully!');
    }

    public function myVideos(Request $request)
    {
        // [SK-SEC-012 | 2026-12-18] null school wala school-admin 403
        Gate::authorize('viewAny', Video::class);

        $user = auth()->user();

        $query = Video::where('user_id', $user->id)
            ->with(['category', 'school']);

        // Apply role-based filters
        if ($user->hasRole('school-admin')) {
            $query->where('school_id', $user->school_id);
        }

        // Apply filters
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        if ($request->has('featured') && $request->featured != '') {
            $query->where('is_featured', $request->featured);
        }

        if ($request->has('search') && $request->search != '') {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        // Apply sorting
        switch ($request->get('sort', 'newest')) {
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;
            case 'views':
                $query->orderBy('views', 'desc');
                break;
            case 'likes':
                $query->orderBy('likes_count', 'desc');
                break;
            default:
                $query->orderBy('created_at', 'desc');
        }

        $videos = $query->paginate(15);

        // Calculate statistics
        $statsQuery = Video::where('user_id', $user->id);

        if ($user->hasRole('school-admin')) {
            $statsQuery->where('school_id', $user->school_id);
        }

        $totalViews = $statsQuery->sum('views');
        $publishedCount = $statsQuery->where('status', 'published')->count();
        $draftCount = $statsQuery->where('status', 'draft')->count();

        return view('dashboard.videos.my-videos', compact(
            'videos',
            'totalViews',
            'publishedCount',
            'draftCount'
        ));
    }
}

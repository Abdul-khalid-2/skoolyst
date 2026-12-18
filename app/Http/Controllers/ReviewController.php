<?php

namespace App\Http\Controllers;

use App\Enums\ModerationStatus;
use App\Models\Review;
use App\Models\School;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class ReviewController extends Controller
{
    /**
     * Display a listing of the reviews.
     */
    public function index(Request $request)
    {
        // Check permissions
        if (!auth()->user()->hasRole(['super-admin', 'school-admin'])) {
            abort(403, 'Unauthorized action.');
        }

        $query = Review::with(['school', 'branch', 'user'])
            ->latest();

        // [SK-SEC-010 | 2026-12-17] School-admin sirf apne school ki reviews dekhe (school_id null ho tab bhi)
        $this->scopeToOwnSchool($query);

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('review', 'like', "%{$search}%")
                    ->orWhere('reviewer_name', 'like', "%{$search}%")
                    ->orWhereHas('school', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('branch', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by school
        if ($request->filled('school_id') && auth()->user()->hasRole('super-admin')) {
            $query->where('school_id', $request->school_id);
        }

        // Filter by branch
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        // Filter by rating
        if ($request->filled('rating')) {
            $query->where('rating', $request->rating);
        }

        // Filter by status (approved/pending if you add that field)
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Get all schools for super-admin filter
        if (auth()->user()->hasRole('super-admin')) {
            $schools = School::orderBy('name')->get();
        } else {
            $schools = collect();
        }

        // Get branches for the selected school
        $branches = collect();
        // [SK-SEC-010 | 2026-12-17] School-admin doosre school ki branches ke naam nahi dekh sakta
        $branchSchoolId = auth()->user()->hasRole('super-admin') ? $request->school_id : auth()->user()->school_id;
        if ($branchSchoolId) {
            $branches = Branch::where('school_id', $branchSchoolId)
                ->orderBy('name')
                ->get();
        }

        $reviews = $query->paginate(20);

        // Get review statistics
        // [SK-SEC-010 | 2026-12-17] Stats bhi usi scope se (pehle 4 baar dohraya hua tha)
        $statsBase = fn () => $this->scopeToOwnSchool(Review::query());
        $reviewStats = [
            'total' => $statsBase()->count(),
            'average_rating' => number_format($statsBase()->avg('rating'), 1),
            'five_star' => $statsBase()->where('rating', 5)->count(),
            'pending' => $statsBase()->where('status', ModerationStatus::Pending)->count(),
        ];

        return view('dashboard.review.index', compact('reviews', 'schools', 'branches', 'reviewStats'));
    }

    /**
     * Show the form for creating a new review.
     */
    public function create()
    {
        if (!auth()->user()->hasRole(['super-admin', 'school-admin'])) {
            abort(403, 'Unauthorized action.');
        }

        // Get schools based on user role
        if (auth()->user()->hasRole('super-admin')) {
            $schools = School::orderBy('name')->get();
        } else {
            $schools = School::where('id', auth()->user()->school_id)->get();
        }

        return view('dashboard.review.create', compact('schools'));
    }

    /**
     * Store a newly created review in storage.
     */
    public function store(Request $request)
    {
        if (!auth()->user()->hasRole(['super-admin', 'school-admin'])) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'school_id' => 'required|exists:schools,id',
            // [SK-SEC-010 | 2026-12-17] Branch usi school ki ho jis ki review hai
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('school_id', $request->school_id)],
            'review' => 'required|string|min:10|max:1000',
            'rating' => 'required|integer|between:1,5',
            'reviewer_name' => 'required|string|max:255',
            'reviewer_email' => 'nullable|email|max:255',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        // [SK-SEC-010 | 2026-12-17] School-admin sirf apne school ke liye review bana sakta hai (SchoolPolicy)
        Gate::authorize('update', School::findOrFail($request->school_id));

        $reviewData = [
            'school_id' => $request->school_id,
            'branch_id' => $request->branch_id,
            'review' => $request->review,
            'rating' => $request->rating,
            'reviewer_name' => $request->reviewer_name,
            'status' => 'approved', // Auto-approve admin created reviews
            'created_by_admin' => true,
            'admin_notes' => $request->admin_notes ?? null,
        ];

        // Add user_id if reviewer_email matches a user
        if ($request->filled('reviewer_email')) {
            $user = User::where('email', $request->reviewer_email)->first();
            if ($user) {
                $reviewData['user_id'] = $user->id;
                $reviewData['reviewer_email'] = $request->reviewer_email;
            }
        }

        Review::create($reviewData);

        return redirect()->route('reviews.index')
            ->with('success', 'Review created successfully.');
    }

    /**
     * Display the specified review.
     */
    public function show(Review $review)
    {
        // [SK-SEC-010 | 2026-12-17] School-admin sirf apne school ki review hi dekh sakta hai (ReviewPolicy)
        Gate::authorize('view', $review);

        $review->load(['school', 'branch', 'user']);

        return view('dashboard.review.show', compact('review'));
    }

    /**
     * Show the form for editing the specified review.
     */
    public function edit(Review $review)
    {
        // [SK-SEC-010 | 2026-12-17] School-admin sirf apne school ki review hi badal sakta hai (ReviewPolicy)
        Gate::authorize('update', $review);

        // Get schools based on user role
        if (auth()->user()->hasRole('super-admin')) {
            $schools = School::orderBy('name')->get();
        } else {
            $schools = School::where('id', auth()->user()->school_id)->get();
        }

        // Get branches for the school
        $branches = Branch::where('school_id', $review->school_id)
            ->orderBy('name')
            ->get();

        return view('dashboard.review.edit', compact('review', 'schools', 'branches'));
    }

    /**
     * Update the specified review in storage.
     */
    public function update(Request $request, Review $review)
    {
        // [SK-SEC-010 | 2026-12-17] School-admin sirf apne school ki review hi badal sakta hai (ReviewPolicy)
        Gate::authorize('update', $review);

        $request->validate([
            'review' => 'required|string|min:10|max:1000',
            'rating' => 'required|integer|between:1,5',
            'reviewer_name' => 'required|string|max:255',
            'status' => 'required|in:pending,approved,rejected',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $review->update([
            'review' => $request->review,
            'rating' => $request->rating,
            'reviewer_name' => $request->reviewer_name,
            'status' => $request->status,
            'admin_notes' => $request->admin_notes,
        ]);

        return redirect()->route('reviews.index')
            ->with('success', 'Review updated successfully.');
    }

    /**
     * Remove the specified review from storage.
     */
    public function destroy(Review $review)
    {
        // [SK-SEC-010 | 2026-12-17] School-admin sirf apne school ki review hi delete kar sakta hai (ReviewPolicy)
        Gate::authorize('delete', $review);

        $review->delete();

        return redirect()->route('reviews.index')
            ->with('success', 'Review deleted successfully.');
    }

    /**
     * Update review status (approve/reject)
     */
    public function updateStatus(Request $request, Review $review): \Illuminate\Http\JsonResponse
    {
        // [SK-SEC-010 | 2026-12-17] JSON jawab 403 ke saath; ReviewPolicy se
        if (Gate::denies('update', $review)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
        }

        $request->validate([
            'status' => 'required|in:pending,approved,rejected',
            'notes'  => 'nullable|string|max:1000',
        ]);

        try {
            $review->update([
                'status'      => $request->status,
                'admin_notes' => $request->filled('notes') ? $request->notes : $review->admin_notes,
            ]);

            $review->refresh();

            return response()->json([
                'success'      => true,
                'message'      => 'Review status updated successfully.',
                'status'       => $review->status instanceof \BackedEnum ? $review->status->value : $review->status,
                'status_badge' => $this->getStatusBadge($review->status),
            ]);

        } catch (\Throwable $e) {
            \Log::error('Review status update failed', [
                'review_id' => $review->id,
                'error'     => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update status. Please try again.',
            ], 500);
        }
    }

    /**
     * Get branches for a school (AJAX)
     */
    public function getBranches(Request $request)
    {
        $request->validate([
            'school_id' => 'required|exists:schools,id'
        ]);

        // [SK-SEC-010 | 2026-12-17] School-admin sirf apne school ki branches (SchoolPolicy)
        Gate::authorize('view', School::findOrFail($request->school_id));

        $branches = Branch::where('school_id', $request->school_id)
            ->orderBy('name')
            ->get();

        return response()->json($branches);
    }

    /**
     * Bulk actions
     */
    public function bulkAction(Request $request)
    {
        $request->validate([
            'action' => 'required|in:approve,reject,delete',
            'reviews' => 'required|array',
            'reviews.*' => 'exists:reviews,id'
        ]);

        $reviews = Review::whereIn('id', $request->reviews);

        // [SK-SEC-010 | 2026-12-17] School-admin sirf apne school ki reviews par (school_id null ho to kisi par nahi)
        $this->scopeToOwnSchool($reviews);

        switch ($request->action) {
            case 'approve':
                $reviews->update(['status' => 'approved']);
                $message = 'Selected reviews approved successfully.';
                break;
            case 'reject':
                $reviews->update(['status' => 'rejected']);
                $message = 'Selected reviews rejected successfully.';
                break;
            case 'delete':
                $reviews->delete();
                $message = 'Selected reviews deleted successfully.';
                break;
        }

        return redirect()->route('reviews.index')
            ->with('success', $message);
    }

    // [SK-SEC-010 | 2026-12-17] School-admin ke liye sirf apne school ki reviews; school_id null ho to kuch nahi (pehle sab dikhti thin)
    private function scopeToOwnSchool($query)
    {
        $user = auth()->user();

        if ($user->hasRole('school-admin') && ! $user->hasRole('super-admin')) {
            return $user->school_id === null
                ? $query->whereRaw('1 = 0')
                : $query->where('school_id', $user->school_id);
        }

        return $query;
    }

    /**
     * Helper function to get status badge
     */
    private function getStatusBadge(mixed $status): string
    {
        $value = $status instanceof \UnitEnum ? $status->value : $status;

        return match ($value) {
            'approved' => '<span class="badge bg-success">Approved</span>',
            'rejected' => '<span class="badge bg-danger">Rejected</span>',
            'pending'  => '<span class="badge bg-warning text-dark">Pending</span>',
            default    => '<span class="badge bg-secondary">' . ucfirst((string) $value) . '</span>',
        };
    }
}

<?php
// app/Http/Controllers/ContactInquiryController.php

namespace App\Http\Controllers;

use App\Http\Requests\AssignContactInquiryRequest;
use App\Http\Requests\StoreContactInquiryRequest;
use App\Http\Requests\UpdateContactInquiryStatusRequest;
use App\Enums\ContactInquiryStatus;
use App\Mail\SchoolContactInquiryMail;
use App\Models\ContactInquiry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ContactInquiryController extends Controller
{
    /**
     * Store a newly created contact inquiry.
     */
    public function store(StoreContactInquiryRequest $request)
    {
        try {
            $sanitizedData = $this->sanitizeInquiryData($request->validated());

            // Add user_id to the data
            $sanitizedData['user_id'] = auth()->id();

            $inquiry = ContactInquiry::create($sanitizedData);

            $this->sendInquiryEmails($inquiry);

            return response()->json([
                'success' => true,
                'message' => 'Your inquiry has been submitted successfully. We will get back to you soon.',
                'inquiry_id' => $inquiry->uuid,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Sorry, there was an error submitting your inquiry. Please try again.',
            ], 500);
        }
    }

    /**
     * Notify the school about a new inquiry and send a confirmation to the visitor.
     * Mail failures are logged but do not break inquiry submission.
     */
    private function sendInquiryEmails(ContactInquiry $inquiry): void
    {
        $inquiry->loadMissing(['school', 'branch']);

        $schoolEmail = $inquiry->school->email ?? null;

        if ($schoolEmail && filter_var($schoolEmail, FILTER_VALIDATE_EMAIL)) {
            try {
                Mail::to($schoolEmail)
                    ->send(new SchoolContactInquiryMail($inquiry, 'school'));
            } catch (\Throwable $e) {
                Log::warning('Failed to email school contact inquiry to school', [
                    'inquiry_id' => $inquiry->id,
                    'school_email' => $schoolEmail,
                    'error' => $e->getMessage(),
                ]);
            }
        } else {
            Log::warning('School inquiry saved but school has no valid email', [
                'inquiry_id' => $inquiry->id,
                'school_id' => $inquiry->school_id,
            ]);
        }

        if ($inquiry->email && filter_var($inquiry->email, FILTER_VALIDATE_EMAIL)) {
            try {
                Mail::to($inquiry->email)
                    ->send(new SchoolContactInquiryMail($inquiry, 'user'));
            } catch (\Throwable $e) {
                Log::warning('Failed to email inquiry confirmation to user', [
                    'inquiry_id' => $inquiry->id,
                    'user_email' => $inquiry->email,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Sanitize inquiry data for security
     */
    private function sanitizeInquiryData(array $data): array
    {
        return [
            'school_id' => (int) $data['school_id'],
            'branch_id' => isset($data['branch_id']) ? (int) $data['branch_id'] : null,
            'name' => $this->cleanInput($data['name']),
            'email' => filter_var($data['email'], FILTER_SANITIZE_EMAIL),
            'phone' => isset($data['phone']) ? $this->cleanInput($data['phone']) : null,
            'subject' => $data['subject'],
            'custom_subject' => isset($data['custom_subject']) ? $this->cleanInput($data['custom_subject']) : null,
            'message' => $this->cleanInput($data['message']),
        ];
    }

    /**
     * Clean and sanitize input string
     */
    private function cleanInput(string $input): string
    {
        // Remove potentially harmful characters
        $cleaned = strip_tags($input);
        $cleaned = htmlspecialchars($cleaned, ENT_QUOTES, 'UTF-8');

        // Remove excessive whitespace
        $cleaned = trim(preg_replace('/\s+/', ' ', $cleaned));

        return $cleaned;
    }

    /**
     * Display inquiries for school admin.
     */
    public function index(Request $request)
    {
        // [SK-SEC-015 | 2026-12-19] null school_id wala school-admin 403 (pehle khali list milti thi); super-admin ko sab
        Gate::authorize('viewAny', ContactInquiry::class);

        $query = $this->visibleInquiries()
            ->with(['school', 'branch', 'assignedAdmin', 'user'])
            ->latest();

        // Filter by status
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $inquiries = $query->paginate(20);

        // Get statistics
        $totalInquiries = $this->visibleInquiries()->count();
        $newInquiries = $this->visibleInquiries()->where('status', ContactInquiryStatus::Inbox)->count();
        $inProgressInquiries = $this->visibleInquiries()->where('status', ContactInquiryStatus::InProgress)->count();
        $resolvedInquiries = $this->visibleInquiries()->where('status', ContactInquiryStatus::Resolved)->count();

        return view('dashboard.inquiries_contacts.index', compact(
            'inquiries',
            'totalInquiries',
            'newInquiries',
            'inProgressInquiries',
            'resolvedInquiries'
        ));
    }

    /**
     * Show specific inquiry for admin.
     */
    public function show(ContactInquiry $inquiry)
    {
        // [SK-SEC-015 | 2026-12-19] Policy (pehle `!==` check tha: super-admin bhi 403 aur int/string ka khatra)
        Gate::authorize('view', $inquiry);

        $inquiry->load(['school', 'branch', 'assignedAdmin']);

        return view('dashboard.inquiries_contacts.show', compact('inquiry'));
    }

    /**
     * Update inquiry status (admin only).
     */
    public function updateStatus(UpdateContactInquiryStatusRequest $request, ContactInquiry $inquiry)
    {
        // [SK-SEC-015 | 2026-12-19] Policy
        Gate::authorize('update', $inquiry);

        $inquiry->update($request->validated());

        return redirect()->back()->with('success', 'Inquiry status updated successfully.');
    }

    /**
     * Assign inquiry to admin user.
     */
    public function assign(AssignContactInquiryRequest $request, ContactInquiry $inquiry)
    {
        // [SK-SEC-015 | 2026-12-19] Policy; assignee ki shart AssignContactInquiryRequest mein
        Gate::authorize('update', $inquiry);

        $inquiry->update([
            'assigned_to' => $request->validated('assigned_to'),
            'status' => ContactInquiryStatus::InProgress,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Inquiry assigned successfully.',
        ]);
    }

    /**
     * Get inquiry statistics for dashboard.
     */
    public function getStats()
    {
        // [SK-SEC-015 | 2026-12-19] Policy; school ka filter visibleInquiries() se
        Gate::authorize('viewAny', ContactInquiry::class);

        $stats = $this->visibleInquiries()
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $total = array_sum($stats);
        $newCount = $stats['new'] ?? 0;

        return response()->json([
            'total' => $total,
            'new' => $newCount,
            'stats' => $stats,
        ]);
    }



    public function getNotificationCount()
    {
        // [SK-SEC-015 | 2026-12-19] route sirf `auth` group mein hai: school-admin (school ke saath) aur super-admin ke ilawa 403
        Gate::authorize('viewAny', ContactInquiry::class);

        // bell sirf school-admin ko dikhta hai, is liye super-admin ke liye count 0 (pehle bhi 0 tha)
        $newCount = auth()->user()->hasRole('super-admin')
            ? 0
            : $this->visibleInquiries()->where('status', ContactInquiryStatus::Inbox)->count();

        return response()->json([
            'count' => $newCount,
        ]);
    }

    /**
     * Mark inquiry as read
     */
    public function markAsRead(ContactInquiry $inquiry)
    {
        // [SK-SEC-015 | 2026-12-19] Policy (route sirf `auth` group mein hai, school-user bhi pahunch sakta tha); JSON 403 purane format mein
        if (Gate::denies('update', $inquiry)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.'
            ], 403);
        }

        $inquiry->update([
            'status' => ContactInquiryStatus::InProgress,
        ]);

        return redirect()->back()->with('success', 'Inquiry marked as read successfully.');
    }

    /**
     * [SK-SEC-015 | 2026-12-19] Query jo is user ko dikhni chahiye: super-admin ko sab, school-admin ko sirf apna school.
     */
    private function visibleInquiries()
    {
        /** @var User $user */
        $user = auth()->user();

        return $user->hasRole('super-admin')
            ? ContactInquiry::query()
            : ContactInquiry::forSchool($user->school_id);
    }

    public function create()
    {
        return view('website.contact');
    }
}

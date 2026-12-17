<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\School;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    /**
     * Display a listing of the events.
     */
    public function index()
    {
        if (auth()->user()->hasRole('super-admin')) {
            $events = Event::with('school')->latest()->paginate(10);
            return view('dashboard.events.index', compact('events'));
        } elseif (auth()->user()->hasRole('school-admin')) {
            $schoolAdminSchoolId = auth()->user()->school_id;
            $events = Event::with('school')->where('school_id', $schoolAdminSchoolId)->latest()->paginate(10);
            return view('dashboard.events.index', compact('events'));
        } else {
            return redirect()->route('dashboard')->with('error', 'Unauthorized access.');
        }
    }

    /**
     * Show the form for creating a new event.
     */
    // app/Http/Controllers/EventController.php
    public function create()
    {
        if (auth()->user()->hasRole('super-admin')) {
            $schools = School::with('branches')->where('status', 'active')->get();
        } elseif (auth()->user()->hasRole('school-admin')) {
            $schoolAdminSchoolId = auth()->user()->school_id;
            $schools = School::with('branches')->where('id', $schoolAdminSchoolId)->where('status', 'active')->get();
        } else {
            return redirect()->route('dashboard')->with('error', 'Unauthorized access.');
        }
        return view('dashboard.events.create', compact('schools'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'school_id' => 'required|exists:schools,id',
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('school_id', $request->input('school_id'))],
            'event_name' => 'required|string|max:255',
            'event_description' => 'required|string',
            'event_date' => 'required|date',
            'event_location' => 'required|string|max:255',
        ]);

        // [SK-SEC-007 | 2026-12-17] sirf apne school ke liye event
        Gate::authorize('update', School::findOrFail($validated['school_id']));

        Event::create($validated);

        return redirect()->route('events.index')
            ->with('success', 'Event created successfully.');
    }


    public function updateStatus(Request $request, Event $event)
    {
        // [SK-SEC-007 | 2026-12-17] apne school ka event hi
        Gate::authorize('update', $event);

        try {
            $validated = $request->validate([
                'status' => 'required|boolean'
            ]);

            // Convert boolean to string for ENUM column
            $statusValue = $validated['status'] ? 'active' : 'inactive';

            $event->update([
                'status' => $statusValue
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Event status updated successfully',
                'event' => $event
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update event status'
            ], 500);
        }
    }

    public function show(Event $event)
    {
        // [SK-SEC-007 | 2026-12-17] apne school ka event hi
        Gate::authorize('view', $event);

        // Load both school and branch relationships
        $event->load(['school', 'branch']);
        return view('dashboard.events.show', compact('event'));
    }

    // Add this method to get branches for a school (for AJAX if needed)
    public function getBranches($schoolId)
    {
        $branches = Branch::where('school_id', $schoolId)
            ->where('status', 'active')
            ->get();

        return response()->json($branches);
    }

    /**
     * Show the form for editing the specified event.
     */
    public function edit(Event $event)
    {
        // [SK-SEC-007 | 2026-12-17] apne school ka event hi
        Gate::authorize('update', $event);

        if (auth()->user()->hasRole('super-admin')) {
            $schools = School::with('branches')->where('status', 'active')->get();
        } elseif (auth()->user()->hasRole('school-admin')) {
            $schoolAdminSchoolId = auth()->user()->school_id;
            $schools = School::with('branches')->where('id', $schoolAdminSchoolId)->where('status', 'active')->get();
        } else {
            return redirect()->route('dashboard')->with('error', 'Unauthorized access.');
        }
        return view('dashboard.events.edit', compact('event', 'schools'));
    }

    /**
     * Update the specified event in storage.
     */
    public function update(Request $request, Event $event)
    {
        // [SK-SEC-007 | 2026-12-17] apne school ka event hi
        Gate::authorize('update', $event);

        $validated = $request->validate([
            'school_id' => 'required|exists:schools,id',
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('school_id', $request->input('school_id'))],
            'event_name' => 'required|string|max:255',
            'event_description' => 'required|string',
            'event_date' => 'required|date',
            'event_location' => 'required|string|max:255',
        ]);

        // [SK-SEC-007 | 2026-12-17] event ko doosre school mein bhi nahi bhej sakte
        Gate::authorize('update', School::findOrFail($validated['school_id']));

        $event->update($validated);

        return redirect()->route('events.index')
            ->with('success', 'Event updated successfully.');
    }

    /**
     * Remove the specified event from storage.
     */
    public function destroy(Event $event)
    {
        // [SK-SEC-007 | 2026-12-17] apne school ka event hi
        Gate::authorize('delete', $event);

        $event->delete();

        return redirect()->route('events.index')
            ->with('success', 'Event deleted successfully.');
    }
}

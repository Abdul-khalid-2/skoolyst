<?php

namespace App\Http\Controllers;

use App\Enums\ActiveStatus;
use App\Models\School;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Services\ImageWebpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a listing of users.
     */
    public function index(Request $request)
    {
        // [SK-SEC-011 | 2026-12-18] Gate::authorize try/catch se PEHLE (403 ke liye)
        Gate::authorize('viewAny', User::class);

        try {
            $roles = collect();
            $schools = collect();

            if (auth()->user()->hasRole('super-admin')) {
                $query = User::with(['school', 'roles']);
                // [SK-SEC-011 | 2026-12-18] role list helper se
                $roles = $this->assignableRoles();
                $schools = School::where('status', ActiveStatus::Active)
                    ->select('id', 'name')
                    ->orderBy('name')
                    ->get();
            } elseif (auth()->user()->hasRole('school-admin')) {
                $schoolId = auth()->user()->school_id;
                $query = User::with(['school', 'roles'])->where('school_id', $schoolId);
                // [SK-SEC-011 | 2026-12-18] school-admin ko super-admin role filter mein nahi dikhta
                $roles = $this->assignableRoles();
                $schools = School::where('id', $schoolId)->select('id', 'name')->get();
            } else {
                return redirect()->route('dashboard')
                    ->with('error', 'Unauthorized access.');
            }

            if ($request->filled('role')) {
                $query->whereHas('roles', function ($q) use ($request) {
                    $q->where('name', $request->role);
                });
            }

            if ($request->filled('school_id') && auth()->user()->hasRole('super-admin')) {
                $query->where('school_id', $request->school_id);
            }

            $search = $request->string('search')->trim()->toString();
            if ($search !== '') {
                $searchableColumns = ['name', 'email', 'phone', 'uuid'];
                $query->where(function ($q) use ($search, $searchableColumns) {
                    $q->where($searchableColumns[0], 'like', '%'.$search.'%');
                    foreach (array_slice($searchableColumns, 1) as $column) {
                        $q->orWhere($column, 'like', '%'.$search.'%');
                    }
                });
            }

            $sortBy = $request->get('sort_by', 'created_at');
            $sortDir = strtolower((string) $request->get('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';
            $allowedSort = [
                'id', 'name', 'email', 'phone', 'school_id', 'created_at', 'email_verified_at', 'school',
            ];
            if (! in_array($sortBy, $allowedSort, true)) {
                $sortBy = 'created_at';
            }

            if ($sortBy === 'school') {
                $query->select('users.*')
                    ->leftJoin('schools', 'users.school_id', '=', 'schools.id')
                    ->orderBy('schools.name', $sortDir);
            } else {
                $query->orderBy($sortBy, $sortDir);
            }

            $users = $query->paginate(10)->withQueryString();

            return view('dashboard.users.index', compact('users', 'roles', 'schools'));
        } catch (\Exception $e) {
            Log::error('Error loading users: '.$e->getMessage());

            return redirect()->back()
                ->with('error', 'Failed to load users. Please try again.');
        }
    }

    /**
     * Show the form for creating a new user.
     */
    public function create()
    {
        // [SK-SEC-011 | 2026-12-18] Gate::authorize try/catch se PEHLE (403 ke liye)
        Gate::authorize('create', User::class);

        try {
            // Get schools for dropdown (only for super-admin)
            $schools = [];

            if (auth()->user()->hasRole('super-admin')) {
                $schools = School::where('status', 'active')
                    ->select('id', 'name')
                    ->orderBy('name')
                    ->get();
            } elseif (auth()->user()->hasRole('school-admin')) {
                // School admin can only create users for their school
                $schools = School::where('id', auth()->user()->school_id)
                    ->select('id', 'name')
                    ->get();
            }

            // [SK-SEC-011 | 2026-12-18] school-admin ko super-admin role nahi dikhta
            $roles = $this->assignableRoles();
            return view('dashboard.users.create', compact('schools', 'roles'));
        } catch (\Exception $e) {
            Log::error('Error loading create user form: '.$e->getMessage());

            return redirect()->back()
                ->with('error', 'Failed to load create user form. Please try again.');
        }
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request, ImageWebpService $imageWebp)
    {
        // [SK-SEC-011 | 2026-12-18] Gate::authorize validate se PEHLE (403 ke liye)
        Gate::authorize('create', User::class);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:100|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'school_id' => [
                'nullable',
                'exists:schools,id',
                function ($attribute, $value, $fail) {
                    // School admin can only assign users to their own school
                    if (auth()->user()->hasRole('school-admin') && $value != auth()->user()->school_id) {
                        $fail('You can only assign users to your own school.');
                    }
                },
            ],
            // [SK-SEC-011 | 2026-12-18] role ki server-side whitelist (school-admin super-admin role nahi de sakta)
            'role' => $this->roleRule(),
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'bio' => 'nullable|string|max:1000',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'status' => 'sometimes|in:active,inactive',
        ]);

        try {
            DB::beginTransaction();

            // Create user
            $user = new User;
            $user->uuid = Str::uuid();
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->password = Hash::make($validated['password']);
            $user->phone = $validated['phone'] ?? null;
            $user->address = $validated['address'] ?? null;
            $user->bio = $validated['bio'] ?? null;

            // Set school_id based on role
            if (auth()->user()->hasRole('super-admin')) {
                $user->school_id = $validated['school_id'] ?? null;
            } elseif (auth()->user()->hasRole('school-admin')) {
                $user->school_id = auth()->user()->school_id;
            }

            $user->save();

            // Handle profile picture upload
            if ($request->hasFile('profile_picture')) {
                $folderName = 'users/'.$user->uuid;
                $path = $imageWebp->putUploadedAsWebp('public', $folderName, $request->file('profile_picture'));
                $user->profile_picture = $path;
                $user->save();
            }

            // Assign role
            $user->assignRole($validated['role']);

            DB::commit();

            $redirect = $request->has('save_and_add')
                ? redirect()->route('users.create')->with('success', 'User created successfully! Create another user.')
                : redirect()->route('users.index')->with('success', 'User created successfully!');

            return $redirect;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating user: '.$e->getMessage());

            return redirect()->back()
                // [SK-SEC-011 | 2026-12-18] exception ka matn user ko nahi dikhana (log mein jata hai)
                ->with('error', 'Error creating user. Please try again.')
                ->withInput();
        }
    }

    /**
     * Display the specified user.
     */
    public function show($id)
    {
        // [SK-SEC-011 | 2026-12-18] pehle user dhoondo, phir Gate::authorize try/catch se PEHLE (warna 403 ki jagah redirect aata hai)
        $user = User::with(['school', 'roles', 'reviews'])->find($id);
        if (! $user) {
            return redirect()->route('users.index')
                ->with('error', 'User not found.');
        }
        Gate::authorize('view', $user);

        try {
            return view('dashboard.users.show', compact('user'));
        } catch (\Exception $e) {
            Log::error('Error loading user details: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Failed to load user details. Please try again.');
        }
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit($id)
    {
        // [SK-SEC-011 | 2026-12-18] pehle user dhoondo, phir Gate::authorize try/catch se PEHLE (warna 403 ki jagah redirect aata hai)
        $user = User::with(['school', 'roles'])->find($id);
        if (! $user) {
            return redirect()->route('users.index')
                ->with('error', 'User not found.');
        }
        Gate::authorize('update', $user);

        try {
            // Get schools for dropdown (only for super-admin)
            $schools = [];
            if (auth()->user()->hasRole('super-admin')) {
                // [SK-SEC-011 | 2026-12-18] user ka maujooda school (chahe inactive ho) dropdown mein rahe, warna save par school_id null ho jata
                $schools = School::where('status', 'active')
                    ->orWhere('id', $user->school_id)
                    ->select('id', 'name')
                    ->orderBy('name')
                    ->get();
            }

            $userRole = $user->roles->first()?->name ?? '';

            // [SK-SEC-011 | 2026-12-18] school-admin ko super-admin role nahi dikhta
            $roles = $this->assignableRoles();
            return view('dashboard.users.edit', compact('user', 'schools', 'userRole', 'roles'));
        } catch (\Exception $e) {
            Log::error('Error loading edit user form: '.$e->getMessage());

            return redirect()->back()
                ->with('error', 'Failed to load edit user form. Please try again.');
        }
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, $id, ImageWebpService $imageWebp)
    {
        // [SK-SEC-011 | 2026-12-18] pehle user dhoondo, phir Gate::authorize try/catch se PEHLE (warna 403 ki jagah redirect aata hai)
        $user = User::find($id);
        if (! $user) {
            return redirect()->route('users.index')
                ->with('error', 'User not found.');
        }
        Gate::authorize('update', $user);

        try {
            // Dynamic validation rules
            $emailRule = ['required', 'email', 'max:100'];
            if ($request->input('email') !== $user->email) {
                $emailRule[] = Rule::unique('users', 'email')->ignore($user->id);
            }

            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => $emailRule,
                'password' => 'nullable|string|min:8|confirmed',
                'school_id' => [
                    'nullable',
                    'exists:schools,id',
                    function ($attribute, $value, $fail) use ($user) {
                        // Super admin can change school_id
                        if (auth()->user()->hasRole('super-admin')) {
                            // No additional validation needed
                        }
                        // School admin cannot change school_id
                        elseif (auth()->user()->hasRole('school-admin') && $value != $user->school_id) {
                            $fail('You cannot change the school assignment.');
                        }
                    },
                ],
                // [SK-SEC-011 | 2026-12-18] role ki server-side whitelist (school-admin super-admin role nahi de sakta)
                'role' => $this->roleRule(),
                'phone' => 'nullable|string|max:20',
                'address' => 'nullable|string|max:500',
                'bio' => 'nullable|string|max:1000',
                'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
                'remove_profile_picture' => 'nullable|boolean',
            ]);

            DB::beginTransaction();

            // Update user basic info
            $user->name = $validated['name'];
            $user->email = $validated['email'];

            // Update password only if provided
            if (! empty($validated['password'])) {
                $user->password = Hash::make($validated['password']);
            }

            $user->phone = $validated['phone'] ?? null;
            $user->address = $validated['address'] ?? null;
            $user->bio = $validated['bio'] ?? null;

            // Update school_id only for super-admin
            // [SK-SEC-011 | 2026-12-18] school_id key aaye to null ("No School") bhi save ho; edit form mein user ka school hamesha dropdown mein hota hai
            if (auth()->user()->hasRole('super-admin') && array_key_exists('school_id', $validated)) {
                $user->school_id = $validated['school_id'];
            }

            $user->save();

            // Handle profile picture removal
            if ($request->filled('remove_profile_picture') && $user->profile_picture) {
                Storage::disk('public')->delete($user->profile_picture);
                $user->profile_picture = null;
                $user->save();
            }

            // Handle profile picture upload
            if ($request->hasFile('profile_picture')) {
                // Delete old profile picture if exists
                if ($user->profile_picture) {
                    Storage::disk('public')->delete($user->profile_picture);
                }

                $folderName = 'users/'.$user->uuid;
                $path = $imageWebp->putUploadedAsWebp('public', $folderName, $request->file('profile_picture'));
                $user->profile_picture = $path;
                $user->save();
            }

            // Update role (sync removes old roles and assigns new one)
            $user->syncRoles([$validated['role']]);

            DB::commit();

            return redirect()->route('users.show', $user->id)
                ->with('success', 'User updated successfully!');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()
                ->withErrors($e->validator)
                ->withInput();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating user: '.$e->getMessage());

            return redirect()->back()
                ->with('error', 'Failed to update user. Please try again.')
                ->withInput();
        }
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy($id)
    {
        // [SK-SEC-011 | 2026-12-18] pehle user dhoondo, phir Gate::authorize try/catch se PEHLE (warna 403 ki jagah redirect aata hai)
        $user = User::find($id);
        if (! $user) {
            return redirect()->route('users.index')
                ->with('error', 'User not found.');
        }
        Gate::authorize('delete', $user);

        try {
            // Prevent users from deleting themselves
            if (auth()->id() === $user->id) {
                return redirect()->route('users.index')
                    ->with('error', 'You cannot delete your own account.');
            }

            DB::beginTransaction();

            // Delete profile picture if exists
            if ($user->profile_picture) {
                Storage::disk('public')->delete($user->profile_picture);
            }

            // Delete the user
            $user->delete();

            DB::commit();

            return redirect()->route('users.index')
                ->with('success', 'User deleted successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting user: '.$e->getMessage());

            return redirect()->back()
                ->with('error', 'Failed to delete user. Please try again.');
        }
    }

    // [SK-SEC-011 | 2026-12-18] school-admin ko super-admin role dikhana/dena band; super-admin ko sab roles
    private function assignableRoles()
    {
        $query = Role::orderBy('name');

        if (! auth()->user()->hasRole('super-admin')) {
            $query->whereIn('name', UserPolicy::SCHOOL_ADMIN_ASSIGNABLE_ROLES);
        }

        return $query->get();
    }

    // [SK-SEC-011 | 2026-12-18] role ka validation rule: school-admin sirf UserPolicy ki whitelist wale roles de sakta hai
    private function roleRule(): array
    {
        if (auth()->user()->hasRole('super-admin')) {
            return ['required', 'string', 'exists:roles,name'];
        }

        return ['required', 'string', 'exists:roles,name', Rule::in(UserPolicy::SCHOOL_ADMIN_ASSIGNABLE_ROLES)];
    }
}

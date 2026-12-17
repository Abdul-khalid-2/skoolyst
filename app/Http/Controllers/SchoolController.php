<?php

namespace App\Http\Controllers;

use App\Rules\NoSpamContent;
use App\Rules\NotDisposableEmail;
use App\Http\Requests\StoreSchoolRequest;
use App\Http\Requests\UpdateSchoolRequest;
use App\Mail\AdminSchoolActivityMail;
use App\Models\Curriculum;
use App\Models\Feature;
use App\Models\School;
use App\Models\User;
use App\Services\AdminSchoolService;
use App\Services\ImageWebpService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SchoolController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = auth()->user();

            if ($user->hasRole('super-admin')) {
                $query = School::query()->select([
                    'id',
                    'name',
                    'email',
                    'contact_number',
                    'city',
                    'address',
                    'status',
                    'school_gender_type',
                    'school_ownership_type',
                    'created_at',
                ]);
            } elseif ($user->hasRole('school-admin')) {
                $query = School::query()
                    ->where('visibility', 'public')
                    ->where('id', $user->school_id)
                    ->select([
                        'id',
                        'name',
                        'email',
                        'contact_number',
                        'city',
                        'status',
                        'address',
                        'school_gender_type',
                        'school_ownership_type',
                        'created_at',
                    ]);
            } else {
                return redirect()->route('dashboard')->with('error', 'Unauthorized access.');
            }

            $search = $request->string('search')->trim()->toString();
            if ($search !== '') {
                $searchableColumns = ['name', 'email', 'contact_number', 'address', 'city'];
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
                'id', 'name', 'email', 'contact_number', 'address', 'city',
                'status', 'school_gender_type', 'school_ownership_type', 'created_at',
            ];
            if (! in_array($sortBy, $allowedSort, true)) {
                $sortBy = 'created_at';
            }

            $query->orderBy($sortBy, $sortDir);

            $schools = $query->paginate(10)->withQueryString();

            return view('dashboard.schooles.index', compact('schools'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to load schools. Please try again.');
        }
    }

    public function create()
    {
        // [SK-SEC-005 | 2026-12-17] sirf super-admin
        Gate::authorize('create', School::class);

        $features = Feature::orderBy('category')->orderBy('name')->get();
        $curriculums = Curriculum::orderBy('name')->get();

        return view('dashboard.schooles.create', compact('features', 'curriculums'));
    }

    public function store(StoreSchoolRequest $request, ImageWebpService $imageWebp, AdminSchoolService $adminSchools)
    {
        try {
            $school = $adminSchools->createSchool($request, $imageWebp);

            $this->notifyAdminOfSchoolActivity($school, 'created');
        } catch (\Throwable $e) {
            report($e);
            $userMessage = 'Could not save the school. Please review the highlighted fields and the message below, then try again.';
            if (str_contains($e->getMessage(), 'GD extension')
                || str_contains($e->getMessage(), 'Imagick extension')
                || str_contains($e->getMessage(), 'Image uploads require')) {
                $userMessage = 'Image upload failed: PHP GD or Imagick is not enabled for this site. Enable extension=gd in the php.ini used by your web server and restart it, or see WEBP_IMAGE_DEPLOY_INSTRUCTIONS.md. You can set IMAGE_NO_DRIVER_STORE_ORIGINAL=true in .env as a temporary workaround.';
            } elseif (config('app.debug')) {
                $userMessage .= ' Technical detail: '.$e->getMessage();
            }

            return redirect()->back()
                ->with('error', $userMessage)
                ->withInput();
        }

        return $request->has('save_and_add')
            ? redirect()->route('schools.create')->with('success', 'School created successfully! Create another school.')
            : redirect()->route('schools.index')->with('success', 'School and admin created successfully!');
    }

    /**
     * Display the specified school.
     */
    public function show($id)
    {
        // [SK-SEC-005 | 2026-12-17] try se bahar, warna 403 catch mein gum ho jata
        Gate::authorize('view', School::findOrFail($id));

        try {
            $school = School::with([
                'profile',
                'curriculums',
                'features',
                'reviews',
                'images',
                'branches',
                'events',
            ])->findOrFail($id);

            return view('dashboard.schooles.show', compact('school'));
        } catch (ModelNotFoundException $e) {
            return redirect()->route('schools.index')->with('error', 'School not found.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to load school details. Please try again.');
        }
    }

    public function edit($id)
    {
        // [SK-SEC-005 | 2026-12-17] try se bahar, warna 403 catch mein gum ho jata
        Gate::authorize('update', School::findOrFail($id));

        try {
            $school = School::with([
                'profile',
                'translations',
                'curriculums',
                'features',
                'reviews',
                'images',
                'branches',
                'events',
            ])->findOrFail($id);

            $user = User::where('school_id', $school->id)->first();

            // Get all features and curriculums for the form
            $features = Feature::orderBy('category')->orderBy('name')->get();
            $curriculums = Curriculum::orderBy('name')->get();

            // Get current school features and curriculums
            $schoolFeatures = $school->features->pluck('id')->toArray();
            $schoolCurriculums = $school->curriculums->pluck('id')->toArray();

            return view('dashboard.schooles.edit', compact(
                'school',
                'user',
                'features',
                'curriculums',
                'schoolFeatures',
                'schoolCurriculums'
            ));
        } catch (ModelNotFoundException $e) {
            return redirect()->route('schools.index')->with('error', 'School not found.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to load school for editing. Please try again.');
        }
    }

    public function update(UpdateSchoolRequest $request, School $school, ImageWebpService $imageWebp, AdminSchoolService $adminSchools)
    {
        $school->load(['profile', 'images', 'user', 'features', 'curriculums']);
        try {
            $adminSchools->updateSchool($school, $request, $imageWebp);
        } catch (\Exception $e) {
            report($e);

            return redirect()->back()->with('error', 'Failed to update school. Please try again.')->withInput();
        }

        $this->notifyAdminOfSchoolActivity($school, 'updated');

        return redirect()->route('schools.show', $school->id)
            ->with('success', 'School updated successfully!');
    }

    public function destroy($id)
    {
        // [SK-SEC-005 | 2026-12-17] try se bahar, warna 403 catch mein gum ho jata
        Gate::authorize('delete', School::findOrFail($id));

        try {
            $school = School::findOrFail($id);
            $school->delete();

            // [SK-SEC-005 | 2026-12-17] 'schools' naam ka route nahi tha
            return redirect()->route('schools.index')
                ->with('success', 'School deleted successfully!');
        } catch (ModelNotFoundException $e) {
            return redirect()->route('schools.index')
                ->with('error', 'School not found.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to delete school. Please try again.');
        }
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'school_name' => ['required', 'string', 'max:255', new NoSpamContent],
            'school_email' => ['required', 'email', 'unique:schools,email', new NotDisposableEmail],
            'school_address' => 'required|string',
            'school_city' => 'required|string',
            'school_contact' => 'nullable|string|max:500',
            'school_whatsapp' => 'nullable|string|regex:/^[0-9+\-\s()]{7,25}$/',
            'school_description' => 'nullable|string',
            'school_facilities' => 'nullable|string',
            'school_gender_type' => 'required|in:girls,boys,co-education,separate-campuses',
            'school_ownership_type' => 'required|in:private,government,semi-government,ngo',
            'school_website' => 'nullable|url',
            'admin_name' => ['required', 'string', 'min:2', 'max:100', new NoSpamContent],
            'admin_email' => ['required', 'email:rfc,dns', 'unique:users,email', new NotDisposableEmail],
            'admin_password' => 'required|string|min:8|confirmed',
            'fee_structure_type' => 'required|in:fixed,class_wise',
            'regular_fees' => 'nullable|numeric|min:0|max:99999999.99',
            'discounted_fees' => 'nullable|numeric|min:0|max:99999999.99',
            'admission_fees' => 'nullable|numeric|min:0|max:99999999.99',
            'class_wise_fees' => 'required_if:fee_structure_type,class_wise|array|min:1|max:5',
            'class_wise_fees.*.range' => 'required|string|max:35',
            'class_wise_fees.*.amount' => 'required|numeric|min:0|max:99999999.99',
            'school_terms' => 'required|accepted',
        ], [
            'regular_fees.numeric' => 'Regular fees must be a valid number.',
            'discounted_fees.numeric' => 'Discounted fees must be a valid number.',
            'admission_fees.numeric' => 'Admission fees must be a valid number.',
            'class_wise_fees.*.amount.numeric' => 'Fee amount must be a valid number.',
        ]);

        try {
            DB::beginTransaction();

            // Prepare fees data based on structure type
            $regularFees = null;
            $discountedFees = null;
            $admissionFees = $validated['admission_fees'] ?? null;
            $classWiseFees = null;

            if ($validated['fee_structure_type'] === 'fixed') {
                $regularFees = $validated['regular_fees'] ?? null;
                $discountedFees = $validated['discounted_fees'] ?? null;
            } else {
                $transformedFees = [];
                if ($validated['fee_structure_type'] === 'class_wise' && isset($validated['class_wise_fees'])) {
                    foreach ($validated['class_wise_fees'] as $feeEntry) {
                        $transformedFees[$feeEntry['range']] = $feeEntry['amount'];
                    }
                }
                $classWiseFees = json_encode($transformedFees);
            }

            // Create the school
            $school = School::create([
                'uuid' => Str::uuid(),
                'name' => $validated['school_name'],
                'email' => $validated['school_email'],
                'address' => $validated['school_address'],
                'city' => $validated['school_city'],
                'contact_number' => $validated['school_contact'],
                'whatsapp_number' => $request->boolean('school_whatsapp_enabled') ? ($validated['school_whatsapp'] ?? null) : null,
                'website' => $validated['school_website'],
                'description' => $validated['school_description'],
                'facilities' => $validated['school_facilities'],
                'school_gender_type' => $validated['school_gender_type'],
                'school_ownership_type' => $validated['school_ownership_type'],
                'fee_structure_type' => $validated['fee_structure_type'],
                'regular_fees' => $regularFees,
                'discounted_fees' => $discountedFees,
                'admission_fees' => $admissionFees,
                'class_wise_fees' => $classWiseFees,
                'status' => 'inactive',
                'visibility' => 'public',
                'publish_date' => now(),
            ]);

            // Create the admin user
            $user = User::create([
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'school_id' => $school->id,
                'password' => $validated['admin_password'],
            ]);

            $user->assignRole('school-admin');

            DB::commit();

            $this->notifyAdminOfSchoolActivity($school, 'registered');

            Auth::login($user);

            return redirect()->route('schools.edit', $school->id)
                ->with('success', 'Welcome! Your school has been registered. Please complete your school profile.');
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('School registration failed', [
                'error' => $e->getMessage(),
                'school_email' => $validated['school_email'] ?? null,
            ]);

            return back()
                ->with('error', 'Something went wrong while registering your school. Please check your details and try again.')
                ->withInput();
        }
    }

    /**
     * Notify the platform admin about school registration/create/update
     * activity. Never allowed to break the calling action — any mail
     * failure is logged, not thrown (same pattern as ContactInquiryController).
     */
    private function notifyAdminOfSchoolActivity(School $school, string $type): void
    {
        try {
            Mail::to('skoolyst@gmail.com')->send(new AdminSchoolActivityMail($school, $type));
        } catch (\Throwable $e) {
            Log::warning('Failed to email admin about school activity', [
                'school_id' => $school->id,
                'type' => $type,
                'error' => $e->getMessage(),
            ]);
        }
    }
}

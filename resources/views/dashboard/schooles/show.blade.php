<x-app-layout>
    <!-- Main Content -->
    <main class="main-content">
        <!-- School Show Page -->
        <section id="school-show" class="page-section active">
            <x-page-header>
                <x-slot name="heading">
                    <h2 class="h4 mb-0">School Details</h2>
                    <p class="mb-0 text-muted">View complete information about {{ $school->name ?? 'School' }}</p>
                </x-slot>
                <x-slot name="actions">
                    <x-button href="{{ route('schools.edit', $school->id) }}" variant="primary" class="me-2">
                        <i class="fas fa-edit me-2"></i> Edit School
                    </x-button>
                    @role('super-admin')
                    <x-button href="{{ route('schools.index') }}" variant="secondary">
                        <i class="fas fa-arrow-left me-2"></i> Back to Schools
                    </x-button>
                    @endrole
                </x-slot>
            </x-page-header>

            <!-- School Header Section -->
            <x-card class="mb-4 overflow-hidden">
                <div class="school-header-card {{ $school->banner_image ? 'has-banner-image' : '' }}"
                    @if($school->banner_image)
                        style="background-image: url('{{ asset('website/' . $school->banner_image) }}'); height: 200px; background-size: cover; background-position: center;"
                    @else
                        style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); height: 150px;"
                    @endif
                    >
                    <div class="school-header-overlay" style="background: rgba(0,0,0,0.3); position: absolute; top: 0; left: 0; right: 0; bottom: 0;"></div>

                    <div class="container position-relative" style="z-index: 2; height: 100%;">
                        <div class="d-flex align-items-center h-100">
                            <div class="school-logo-wrapper me-3">
                                @if(optional($school->profile)->logo)
                                <img src="{{ asset('website/'. $school->profile->logo) }}" alt="{{ $school->name }} Logo" class="school-logo-img rounded" style="width: 80px; height: 80px; object-fit: cover; border: 3px solid white;">
                                @else
                                <div class="school-logo-placeholder rounded d-flex align-items-center justify-content-center" style="width: 80px; height: 80px; background: rgba(255,255,255,0.2);">
                                    <i class="fas fa-school text-white"></i>
                                </div>
                                @endif
                            </div>

                            <div class="school-text-content text-white">
                                <h1 class="h3 mb-1">{{ $school->banner_title ?? $school->name ?? 'School Name' }}</h1>
                                @if($school->banner_tagline)
                                <p class="mb-1">{{ $school->banner_tagline ?? "" }}</p>
                                @endif
                                <p class="mb-0 opacity-75">{{ $school->name ?? 'School' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </x-card>

            <div class="row">
                <div class="col-lg-8">
                    <!-- Basic Information Card -->
                    <x-card class="mb-4">
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">Basic Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>School Name:</strong>
                                    <p>{{ $school->name ?? 'Not available' }}</p>
                                </div>
                                <div class="col-md-6">
                                    <strong>Gender type:</strong>
                                    <p>{{ $school->school_gender_type?->label() ?? 'Not specified' }}</p>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Ownership:</strong>
                                    <p>{{ $school->school_ownership_type?->label() ?? 'Not specified' }}</p>
                                </div>
                                <div class="col-md-6">
                                    <strong>Email:</strong>
                                    <p>{{ $school->email ?? 'Not provided' }}</p>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-12">
                                    <strong>Contact Number:</strong>
                                    <p class="mb-0" style="white-space: pre-line;">{{ $school->contact_number ?? 'Not provided' }}</p>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-12">
                                    <strong>Address:</strong>
                                    <p>
                                        @if($school->address && $school->city)
                                            {{ $school->address }}, {{ $school->city }}
                                        @else
                                            Address not available
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Website:</strong>
                                    <p>
                                        @if($school->website)
                                        <a href="{{ $school->website }}" target="_blank">{{ $school->website }}</a>
                                        @else
                                        Not provided
                                        @endif
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <strong>Created At:</strong>
                                    <p>{{ $school->created_at ? $school->created_at->format('M d, Y') : 'N/A' }}</p>
                                </div>
                            </div>
                        </div>
                    </x-card>

                    <!-- About School Section -->
                    <x-card class="mb-4">
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">About Our School</h5>
                        </div>
                        <div class="card-body">
                            <p class="mb-0">{{ $school->description ?? 'No description available for this school.' }}</p>
                        </div>
                    </x-card>

                    <!-- Quick Facts Section -->
                    <x-card class="mb-4">
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">Quick Facts</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-calendar text-primary me-3"></i>
                                        <div>
                                            <strong>Established</strong>
                                            <p class="mb-0">{{ optional($school->profile)->established_year ?? 'N/A' }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-users text-primary me-3"></i>
                                        <div>
                                            <strong>Student Strength</strong>
                                            <p class="mb-0">{{ optional($school->profile)->student_strength ?? 'N/A' }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-chalkboard-teacher text-primary me-3"></i>
                                        <div>
                                            <strong>Faculty</strong>
                                            <p class="mb-0">{{ optional($school->profile)->faculty_count ?? 'N/A' }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-building text-primary me-3"></i>
                                        <div>
                                            <strong>Campus Size</strong>
                                            <p class="mb-0">{{ optional($school->profile)->campus_size ?? 'N/A' }}</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Additional Quick Facts from JSON -->
                                @if($school->profile && $school->profile->quick_facts)
                                @php
                                $quickFacts = json_decode($school->profile->quick_facts, true);
                                @endphp

                                @if(is_array($quickFacts))
                                    @foreach($quickFacts as $key => $value)
                                    @if(!in_array($key, ['established_year', 'student_strength', 'faculty_count', 'campus_size']) && !empty($value))
                                    <div class="col-md-6 mb-3">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-check-circle text-primary me-3"></i>
                                            <div>
                                                <strong>{{ ucfirst(str_replace('_', ' ', $key)) }}</strong>
                                                <p class="mb-0">{{ $value }}</p>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
                                    @endforeach
                                @endif
                                @endif
                            </div>

                            @if(!$school->profile || (!$school->profile->established_year && !$school->profile->student_strength && !$school->profile->faculty_count && !$school->profile->campus_size))
                            <div class="text-center py-3">
                                <i class="fas fa-info-circle fa-2x text-muted mb-2"></i>
                                <p class="text-muted mb-0">Quick facts information not available.</p>
                            </div>
                            @endif
                        </div>
                    </x-card>

                    <!-- Gallery Section -->
                    <x-card class="mb-4">
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">School Gallery</h5>
                        </div>
                        <div class="card-body">
                            @if($school->images && $school->images->count() > 0)
                            <div class="row">
                                @foreach($school->images as $image)
                                <div class="col-md-4 mb-4">
                                    <x-card>
                                        <img src="{{ asset('website/' . $image->image_path) }}"
                                            class="card-img-top"
                                            alt="{{ $image->title ?? 'School Image' }}"
                                            style="height: 200px; object-fit: cover;"
                                            onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZGRkIi8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCwgc2Fucy1zZXJpZiIgZm9udC1zaXplPSIxNCIgZmlsbD0iIzk5OSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPkltYWdlIE5vdCBGb3VuZDwvdGV4dD48L3N2Zz4='">
                                        @if($image->title)
                                        <div class="card-footer">
                                            <p class="mb-0">{{ $image->title }}</p>
                                        </div>
                                        @endif
                                    </x-card>
                                </div>
                                @endforeach
                            </div>
                            @else
                            <div class="text-center py-5">
                                <i class="fas fa-images fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No gallery images available.</p>
                            </div>
                            @endif
                        </div>
                    </x-card>

                    <!-- Curriculum Section -->
                    <x-card class="mb-4">
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">Curriculum & Programs</h5>
                        </div>
                        <div class="card-body">
                            @if($school->curriculums && $school->curriculums->count() > 0)
                            <div class="row">
                                @foreach($school->curriculums as $curriculum)
                                <div class="col-md-6 mb-4">
                                    <x-card class="h-100">
                                        <div class="card-body">
                                            <h5 class="card-title">{{ $curriculum->name ?? 'Unnamed Curriculum' }}</h5>
                                            <p class="card-text">{{ $curriculum->description ?? 'No description available.' }}</p>
                                        </div>
                                    </x-card>
                                </div>
                                @endforeach
                            </div>
                            @else
                            <div class="text-center py-5">
                                <i class="fas fa-book fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Curriculum information not available.</p>
                            </div>
                            @endif
                        </div>
                    </x-card>

                    <!-- Facilities Section -->
                    <x-card class="mb-4">
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">Facilities & Features</h5>
                        </div>
                        <div class="card-body">
                            @if($school->features && $school->features->count() > 0)
                            <div class="row">
                                @foreach($school->features as $feature)
                                <div class="col-md-6 mb-3">
                                    <div class="d-flex align-items-start">
                                        <i class="fas fa-{{ $feature->icon ?? 'check' }} text-primary mt-1 me-3"></i>
                                        <div>
                                            <h6 class="mb-1">{{ $feature->name ?? 'Unnamed Feature' }}</h6>
                                            @if(isset($feature->pivot) && $feature->pivot->description)
                                            <p class="text-muted mb-0 small">{{ $feature->pivot->description }}</p>
                                            @elseif($feature->description)
                                            <p class="text-muted mb-0 small">{{ $feature->description }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            @else
                            <div class="text-center py-5">
                                <i class="fas fa-building fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Facilities information not available.</p>
                            </div>
                            @endif
                        </div>
                    </x-card>

                    <!-- Mission & Vision Section -->
                    <x-card class="mb-4">
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">Mission & Vision</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                @if($school->profile && $school->profile->mission)
                                <div class="col-md-4 mb-4">
                                    <x-card class="h-100 text-center">
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <i class="fas fa-bullseye fa-2x text-primary"></i>
                                            </div>
                                            <h5>Our Mission</h5>
                                            <p class="card-text">{{ $school->profile->mission }}</p>
                                        </div>
                                    </x-card>
                                </div>
                                @endif

                                @if($school->profile && $school->profile->vision)
                                <div class="col-md-4 mb-4">
                                    <x-card class="h-100 text-center">
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <i class="fas fa-eye fa-2x text-primary"></i>
                                            </div>
                                            <h5>Our Vision</h5>
                                            <p class="card-text">{{ $school->profile->vision }}</p>
                                        </div>
                                    </x-card>
                                </div>
                                @endif

                                @if($school->profile && $school->profile->school_motto)
                                <div class="col-md-4 mb-4">
                                    <x-card class="h-100 text-center">
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <i class="fas fa-quote-left fa-2x text-primary"></i>
                                            </div>
                                            <h5>Our Motto</h5>
                                            <p class="card-text">"{{ $school->profile->school_motto }}"</p>
                                        </div>
                                    </x-card>
                                </div>
                                @endif
                            </div>

                            @if(!$school->profile || (!$school->profile->mission && !$school->profile->vision && !$school->profile->school_motto))
                            <div class="text-center py-5">
                                <i class="fas fa-bullseye fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Mission and vision information not available.</p>
                            </div>
                            @endif
                        </div>
                    </x-card>

                    <!-- Reviews Section -->
                    <x-card class="mb-4">
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">Parent & Student Reviews</h5>
                        </div>
                        <div class="card-body">
                            @if($school->reviews && $school->reviews->count() > 0)
                            <div class="row">
                                @foreach($school->reviews as $review)
                                <div class="col-12 mb-4">
                                    <x-card>
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <div>
                                                    <h6 class="mb-1">
                                                        {{ $review->user_id ? ($review->user->name ?? 'Unknown User') : ($review->reviewer_name ?? 'Anonymous') }}
                                                        @if($review->user_id)
                                                        <x-badge variant="success" class="ms-1">Verified</x-badge>
                                                        @endif
                                                    </h6>
                                                    <div class="text-warning">
                                                        @for($i = 1; $i <= 5; $i++)
                                                            @if($i <= ($review->rating ?? 0))
                                                            <i class="fas fa-star"></i>
                                                            @else
                                                            <i class="far fa-star"></i>
                                                            @endif
                                                            @endfor
                                                    </div>
                                                </div>
                                                <small class="text-muted">{{ $review->created_at ? $review->created_at->format('M d, Y') : 'Date not available' }}</small>
                                            </div>
                                            <p class="mb-0">{{ $review->review ?? 'No review content' }}</p>
                                        </div>
                                    </x-card>
                                </div>
                                @endforeach
                            </div>
                            @else
                            <div class="text-center py-5">
                                <i class="fas fa-star fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No reviews yet.</p>
                            </div>
                            @endif
                        </div>
                    </x-card>

                    <!-- Events Section -->
                    <x-card class="mb-4">
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">Upcoming Events</h5>
                        </div>
                        <div class="card-body">
                            @if($school->events && $school->events->count() > 0)
                            <div class="row">
                                @foreach($school->events as $event)
                                <div class="col-md-6 mb-4">
                                    <x-card class="h-100">
                                        <div class="card-body">
                                            <div class="d-flex align-items-start">
                                                <div class="bg-primary text-white text-center rounded me-3" style="width: 60px;">
                                                    <div class="p-2">
                                                        <div class="fw-bold">{{ $event->event_date ? \Carbon\Carbon::parse($event->event_date)->format('d') : '??' }}</div>
                                                        <div class="small">{{ $event->event_date ? \Carbon\Carbon::parse($event->event_date)->format('M') : '???' }}</div>
                                                    </div>
                                                </div>
                                                <div>
                                                    <h5 class="card-title mb-1">{{ $event->event_name ?? 'Unnamed Event' }}</h5>
                                                    <p class="card-text mb-2">{{ $event->event_description ?? 'No description available' }}</p>
                                                    <div class="d-flex align-items-center text-muted small">
                                                        <i class="fas fa-map-marker-alt me-1"></i>
                                                        {{ $event->event_location ?? 'Location not specified' }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </x-card>
                                </div>
                                @endforeach
                            </div>
                            @else
                            <div class="text-center py-5">
                                <i class="fas fa-calendar fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No upcoming events scheduled.</p>
                            </div>
                            @endif
                        </div>
                    </x-card>

                    <!-- Branches Section -->
                    <x-card class="mb-4">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Our Branches</h5>
                            <x-button href="{{ route('schools.branches.create', $school) }}" variant="primary" class="btn-sm">
                                <i class="fas fa-plus me-1"></i> Add Branch
                            </x-button>
                        </div>
                        <div class="card-body">
                            @if($school->branches && $school->branches->count() > 0)
                            <div class="row">
                                @foreach($school->branches as $branch)
                                <div class="col-md-6 mb-4">
                                    <x-card class="h-100">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h5 class="card-title mb-0">{{ $branch->name ?? 'Unnamed Branch' }}</h5>
                                                @if($branch->is_main_branch)
                                                <x-badge variant="primary">Main Branch</x-badge>
                                                @endif
                                            </div>
                                            <div class="mb-3">
                                                <div class="d-flex align-items-center mb-1">
                                                    <i class="fas fa-map-marker-alt text-muted me-2"></i>
                                                    <span>
                                                        @if($branch->address && $branch->city)
                                                            {{ $branch->address }}, {{ $branch->city }}
                                                        @else
                                                            Address not available
                                                        @endif
                                                    </span>
                                                </div>
                                                @if($branch->contact_number)
                                                <div class="d-flex align-items-center mb-1">
                                                    <i class="fas fa-phone text-muted me-2"></i>
                                                    <span>{{ $branch->contact_number }}</span>
                                                </div>
                                                @endif
                                                @if($branch->branch_head_name)
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-user-tie text-muted me-2"></i>
                                                    <span>{{ $branch->branch_head_name }}</span>
                                                </div>
                                                @endif
                                            </div>
                                            <div class="btn-group">
                                                <x-button href="{{ route('schools.branches.show', [$school, $branch]) }}" variant="outline-primary" class="btn-sm">
                                                    <i class="fas fa-eye me-1"></i> View
                                                </x-button>
                                                <x-button href="{{ route('schools.branches.edit', [$school, $branch]) }}" variant="outline-secondary" class="btn-sm">
                                                    <i class="fas fa-edit me-1"></i> Edit
                                                </x-button>
                                            </div>
                                        </div>
                                    </x-card>
                                </div>
                                @endforeach
                            </div>
                            @else
                            <div class="text-center py-5">
                                <i class="fas fa-code-branch fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No branches information available.</p>
                                <x-button href="{{ route('schools.branches.create', $school) }}" variant="primary">
                                    <i class="fas fa-plus me-1"></i> Add First Branch
                                </x-button>
                            </div>
                            @endif
                        </div>
                    </x-card>
                </div>

                <div class="col-lg-4">
                    <!-- Actions Card -->
                    <x-card class="mb-4">
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <x-button href="{{ route('schools.edit', $school->id) }}" variant="primary">
                                    <i class="fas fa-edit me-2"></i> Edit School
                                </x-button>
                                <x-button href="{{ route('schools.branches.create', $school) }}" variant="success">
                                    <i class="fas fa-plus me-2"></i> Add Branch
                                </x-button>
                                {{-- [SK-SEC-005 | 2026-12-17] delete button sirf super-admin ko --}}
                                @can('delete', $school)
                                <form action="{{ route('schools.destroy', $school->id) }}" method="POST" class="d-grid">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="danger"
                                        onclick="return confirm('Are you sure you want to delete this school?')">
                                        <i class="fas fa-trash me-2"></i> Delete School
                                    </x-button>
                                </form>
                                @endcan
                            </div>
                        </div>
                    </x-card>

                    <!-- School Statistics -->
                    <x-card class="mb-4">
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">School Statistics</h5>
                        </div>
                        <div class="card-body">
                            @if($school->profile && ($school->profile->visitor_count > 0 || $school->profile->total_time_spent > 0))
                            <div class="row text-center">
                                @if($school->profile->visitor_count > 0)
                                <div class="col-6 mb-3">
                                    <div class="border rounded p-3">
                                        <h3 class="text-primary mb-1">{{ $school->profile->visitor_count }}</h3>
                                        <small class="text-muted">Profile Visitors</small>
                                    </div>
                                </div>
                                @endif
                                @if($school->profile->total_time_spent > 0)
                                <div class="col-6 mb-3">
                                    <div class="border rounded p-3">
                                        <h3 class="text-primary mb-1">{{ round($school->profile->total_time_spent / 60) }}</h3>
                                        <small class="text-muted">Minutes Spent</small>
                                    </div>
                                </div>
                                @endif
                                @if($school->profile->last_visited_at)
                                <div class="col-12">
                                    <div class="border rounded p-3">
                                        <h5 class="text-primary mb-1">{{ $school->profile->last_visited_at->format('M d, Y') }}</h5>
                                        <small class="text-muted">Last Visited</small>
                                    </div>
                                </div>
                                @endif
                            </div>
                            @else
                            <p class="text-muted text-center mb-0">No statistics available yet.</p>
                            @endif

                            <hr>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span>Total Reviews</span>
                                <x-badge variant="primary">{{ $school->reviews ? $school->reviews->count() : 0 }}</x-badge>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span>Upcoming Events</span>
                                <x-badge variant="success">{{ $school->events ? $school->events->where('event_date', '>=', now())->count() : 0 }}</x-badge>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span>Total Branches</span>
                                <x-badge variant="info">{{ $school->branches ? $school->branches->count() : 0 }}</x-badge>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span>Active Since</span>
                                <x-badge variant="info">{{ $school->created_at ? $school->created_at->diffForHumans() : 'N/A' }}</x-badge>
                            </div>
                        </div>
                    </x-card>

                    <!-- Contact Information -->
                    <x-card class="mb-4">
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">Contact Information</h5>
                        </div>
                        <div class="card-body">
                            @if($school->contact_number)
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-phone text-muted me-2"></i>
                                <span style="white-space: pre-line;">{{ $school->contact_number }}</span>
                            </div>
                            @endif
                            @if($school->email)
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-envelope text-muted me-2"></i>
                                <span>{{ $school->email }}</span>
                            </div>
                            @endif
                            @if($school->website)
                            <div class="d-flex align-items-center mb-3">
                                <i class="fas fa-globe text-muted me-2"></i>
                                <a href="{{ $school->website }}" target="_blank">Visit Website</a>
                            </div>
                            @endif
                            <div class="d-flex align-items-center">
                                <i class="fas fa-map-marker-alt text-muted me-2"></i>
                                <span>
                                    @if($school->address && $school->city)
                                        {{ $school->address }}, {{ $school->city }}
                                    @else
                                        Address not available
                                    @endif
                                </span>
                            </div>
                        </div>
                    </x-card>

                    <!-- Fee Structure -->
                    <x-card class="mb-4">
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">Fee Structure</h5>
                        </div>
                        <div class="card-body">

                            {{-- ✅ FIXED STRUCTURE --}}
                            @if($school->fee_structure_type?->value === 'fixed')

                                @if($school->regular_fees)
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Regular Fees:</span>
                                        <strong>Rs {{ number_format($school->regular_fees) }}/month</strong>
                                    </div>
                                @endif

                                @if($school->discounted_fees)
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Discounted Fees:</span>
                                        <strong>Rs {{ number_format($school->discounted_fees) }}/month</strong>
                                    </div>
                                @endif

                                @if($school->admission_fees)
                                    <div class="d-flex justify-content-between">
                                        <span>Admission Fees:</span>
                                        <strong>{{ $school->admission_fees }}</strong>
                                    </div>
                                @endif

                                @if(!$school->regular_fees && !$school->discounted_fees && !$school->admission_fees)
                                    <p class="text-muted text-center mb-0">Fee information not available.</p>
                                @endif

                            {{-- ✅ CLASS-WISE STRUCTURE --}}
                            @elseif($school->fee_structure_type?->value === 'class_wise')

                                @php
                                    $classFees = is_array($school->class_wise_fees)
                                        ? $school->class_wise_fees
                                        : json_decode($school->class_wise_fees, true);
                                @endphp

                                @if(!empty($classFees) && is_array($classFees))

                                    <table class="table table-bordered mb-3">
                                        <thead>
                                            <tr>
                                                <th>Classes</th>
                                                <th>Fees</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($classFees as $range => $amount)
                                                <tr>
                                                    <td>{{ $range }}</td>
                                                    <td>Rs {{ $amount }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>

                                @else
                                    <p class="text-muted text-center mb-2">Class-wise fee information not available.</p>
                                @endif

                                {{-- Admission Fees (Optional) --}}
                                @if($school->admission_fees)
                                    <div class="d-flex justify-content-between mt-2">
                                        <span>Admission Fees:</span>
                                        <strong>{{ $school->admission_fees }}</strong>
                                    </div>
                                @endif

                            {{-- ❌ UNKNOWN TYPE --}}
                            @else
                                <p class="text-muted text-center mb-0">Fee structure not defined.</p>
                            @endif
                        </div>
                    </x-card>

                    <!-- Social Media -->
                    <x-card>
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">Social Media</h5>
                        </div>
                        <div class="card-body">
                            @if($school->profile && $school->profile->social_media)
                            @php
                            $socialMedia = json_decode($school->profile->social_media, true);
                            @endphp

                            @if(is_array($socialMedia) && count(array_filter($socialMedia)) > 0)
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($socialMedia as $platform => $url)
                                @if($url && is_string($url))
                                <x-button href="{{ $url }}" variant="outline-primary" class="btn-sm" target="_blank" title="{{ ucfirst($platform) }}">
                                    <i class="fab fa-{{ $platform }} me-1"></i> {{ ucfirst($platform) }}
                                </x-button>
                                @endif
                                @endforeach
                            </div>
                            @else
                            <p class="text-muted text-center mb-0">No social media links available.</p>
                            @endif
                            @else
                            <p class="text-muted text-center mb-0">No social media links available.</p>
                            @endif
                        </div>
                    </x-card>
                    <x-card>
                        <div class="card-header bg-white">
                            <h5 class="card-title mb-0">Profile Visitors</h5>
                        </div>
                        <div class="card-body">
                            @if($school->profile && ($school->profile->visitor_count > 0 || $school->profile->total_time_spent > 0))
                            <div class="school-statistics">
                                <div class="stats-grid">
                                    @if($school->profile->visitor_count > 0)
                                    <div class="stat-item text-center mb-3">
                                        <div class="stat-number text-primary">{{ $school->profile->visitor_count }}</div>
                                        <div class="stat-label text-muted">Profile Visitors</div>
                                    </div>
                                    @endif
                                    @if($school->profile->total_time_spent > 0)
                                    <div class="stat-item text-center mb-3">
                                        <div class="stat-number text-primary">{{ round($school->profile->total_time_spent / 60) }}</div>
                                        <div class="stat-label text-muted">Minutes Spent</div>
                                    </div>
                                    @endif
                                    @if($school->profile->last_visited_at)
                                    <div class="stat-item text-center">
                                        <div class="stat-number text-primary">{{ $school->profile->last_visited_at->format('M d') }}</div>
                                        <div class="stat-label text-muted">Last Visited</div>
                                    </div>
                                    @endif
                                </div>
                            </div>
                            @else
                            <p class="text-muted text-center mb-0">No visitor data available.</p>
                            @endif
                        </div>
                    </x-card>
                </div>
            </div>
        </section>
    </main>
</x-app-layout>
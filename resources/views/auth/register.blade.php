@extends('website.layout.app')

{{-- [SK-SEO-006 | 2026-12-16] auth page: unique title aur noindex,follow; layout ka generic title/description/og band (canonical layout se) --}}
@php
    $pageSetsOwnMeta = true;
@endphp

@push('meta')
<title>{{ __('meta.register_title') }}</title>
<meta name="robots" content="noindex,follow">
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/global.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/navigation.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/registration.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/footer.css') }}">
<style>
    /* ── School Registration Error Summary ── */
    .school-error-summary {
        background: #fef2f2;
        border: 1.5px solid #fca5a5;
        border-left: 4px solid #dc2626;
        border-radius: 8px;
        padding: 1rem 1.25rem;
        margin-bottom: 1.5rem;
        animation: errorShake 0.4s ease;
    }
    @keyframes errorShake {
        0%, 100% { transform: translateX(0); }
        20%       { transform: translateX(-6px); }
        40%       { transform: translateX(6px); }
        60%       { transform: translateX(-4px); }
        80%       { transform: translateX(4px); }
    }
    .school-error-summary__header {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #dc2626;
        font-size: 0.9rem;
        margin-bottom: 0.75rem;
    }
    .school-error-summary__header i { font-size: 1.1rem; flex-shrink: 0; }
    .school-error-summary__header strong { flex: 1; font-weight: 600; }
    .school-error-summary__close {
        background: none; border: none; color: #dc2626;
        font-size: 1.25rem; cursor: pointer; padding: 0;
        line-height: 1; opacity: 0.7; flex-shrink: 0;
    }
    .school-error-summary__close:hover { opacity: 1; }
    .school-error-summary__list {
        margin: 0; padding-left: 1.25rem; list-style: disc;
    }
    .school-error-summary__list li {
        color: #b91c1c; font-size: 0.875rem;
        margin-bottom: 0.35rem; line-height: 1.4;
    }
    .school-error-summary__list li:last-child { margin-bottom: 0; }
    .school-error-summary__list li a.error-goto-step {
        color: #b91c1c; text-decoration: underline;
        text-underline-offset: 2px; cursor: pointer; font-weight: 600;
    }
    .school-error-summary__list li a.error-goto-step:hover { color: #7f1d1d; }
</style>
@endpush

@section('content')

<!-- ==================== REGISTER SECTION ==================== -->
<section class="register-section">
    <div class="container">
                <h2 class="register-title">Create Your Account</h2>
                <p class="register-subtitle">Choose your account type and join SKOOLYST</p>

                <!-- Registration Type Selector -->
                <div class="registration-type">
                    <div class="type-btn active" data-type="user">
                        <div class="type-icon">
                            <i class="fas fa-user"></i>
                        </div>
                        <h4>Parent/Student</h4>
                        <p style="font-size: 0.9rem; opacity: 0.8;">Find and compare schools</p>
                    </div>
                    <div class="type-btn" data-type="school">
                        <div class="type-icon">
                            <i class="fas fa-school"></i>
                        </div>
                        <h4>School</h4>
                        <p style="font-size: 0.9rem; opacity: 0.8;">Register your institution</p>
                    </div>
                </div>

                <!-- User Registration Form -->
                <div id="userRegistration">
                    <form method="POST" action="{{ route('register') }}">
                        @csrf
                        <x-spam-guard />

                        <!-- Sticky Error Summary -->
                        <div id="userErrorSummary" class="school-error-summary" style="display:none;" role="alert" aria-live="polite">
                            <div class="school-error-summary__header">
                                <i class="fas fa-exclamation-circle"></i>
                                <strong>Please fix the following errors before continuing:</strong>
                                <button type="button" class="school-error-summary__close" id="closeUserErrorSummary" aria-label="Close">&times;</button>
                            </div>
                            <ul id="userErrorList" class="school-error-summary__list"></ul>
                        </div>

                        <div class="row">
                            <div class="col-12 col-md-6 col-lg-4">
                                <div class="form-group">
                                    <label for="name" class="form-label">Full Name</label>
                                    <input id="name" class="form-control" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="Enter your full name">
                                    @if ($errors->has('name'))
                                    <div class="input-error">
                                        {{ $errors->first('name') }}
                                    </div>
                                    @endif
                                </div>
                            </div>
                            <div class="col-12 col-md-6 col-lg-4">
                                <div class="form-group">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="Enter your email">
                                    @if ($errors->has('email'))
                                    <div class="input-error">
                                        {{ $errors->first('email') }}
                                    </div>
                                    @endif
                                </div>
                            </div>
                            <div class="col-12 col-md-6 col-lg-4">
                                <div class="form-group">
                                    <label for="password" class="form-label">Password</label>
                                    <input id="password" class="form-control" type="password" name="password" required autocomplete="new-password" placeholder="Create a password">
                                    @if ($errors->has('password'))
                                    <div class="input-error">
                                        {{ $errors->first('password') }}
                                    </div>
                                    @endif
                                </div>
                            </div>
                            <div class="col-12 col-md-6 col-lg-4">
                                <div class="form-group">
                                    <label for="password_confirmation" class="form-label">Confirm Password</label>
                                    <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Confirm your password">
                                </div>
                            </div>
                        </div>

                        <div class="form-check">
                            <input id="agree_terms" type="checkbox" class="form-check-input" name="agree_terms" required>
                            <label for="agree_terms" class="form-check-label">
                                I agree to the <a href="{{ route('website.terms') }}" style="color: #4361ee;">Terms of Service</a> and <a href="{{ route('website.privacy') }}" style="color: #4361ee;">Privacy Policy</a>
                            </label>
                        </div>

                        <button type="submit" class="register-btn">
                            Create Account
                        </button>
                    </form>

                    <div class="auth-divider"><span>or</span></div>

                    <a href="{{ route('auth.google.redirect') }}" class="google-btn">
                        <img src="{{ asset('assets/images/google-icon.svg') }}" alt="" width="18" height="18">
                        Continue with Google
                    </a>

                    <div class="login-link">
                        Already have an account? <a href="{{ route('login') }}">Login now</a>
                    </div>
                </div>

                <!-- School Registration Form -->
                <div id="schoolRegistration" class="school-registration">
                    <form method="POST" action="{{ route('school.register') }}">
                        @csrf
                        <x-spam-guard />

                        <!-- Sticky Error Summary -->
                        <div id="schoolErrorSummary" class="school-error-summary" style="display:none;" role="alert" aria-live="polite">
                            <div class="school-error-summary__header">
                                <i class="fas fa-exclamation-circle"></i>
                                <strong>Please fix the following errors before continuing:</strong>
                                <button type="button" class="school-error-summary__close" id="closeErrorSummary" aria-label="Close">&times;</button>
                            </div>
                            <ul id="schoolErrorList" class="school-error-summary__list"></ul>
                        </div>

                        <!-- Step 1: School Basic Information -->
                        <div class="form-step active" data-step="1">
                            <h3 style="margin-bottom: 1.5rem; color: #1a1a1a;">School Information</h3>

                            <div class="row">
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="form-group">
                                        <label for="school_name" class="form-label">School Name *</label>
                                        <input id="school_name" class="form-control" type="text" name="school_name" value="{{ old('school_name') }}" required placeholder="Enter school name">
                                        @if ($errors->has('school_name'))
                                        <div class="input-error">
                                            {{ $errors->first('school_name') }}
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="form-group">
                                        <label for="school_email" class="form-label">School Email *</label>
                                        <input id="school_email" class="form-control" type="email" name="school_email" value="{{ old('school_email') }}" required placeholder="Enter school email">
                                        @if ($errors->has('school_email'))
                                        <div class="input-error">
                                            {{ $errors->first('school_email') }}
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="form-group">
                                        <label for="school_address" class="form-label">Address *</label>
                                        <input id="school_address" class="form-control" type="text" name="school_address" value="{{ old('school_address') }}" required placeholder="Enter school address">
                                        @if ($errors->has('school_address'))
                                        <div class="input-error">
                                            {{ $errors->first('school_address') }}
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="form-group">
                                        <label for="school_city" class="form-label">City *</label>
                                       <select id="school_city" class="form-control js-select2 js-select2-tags" name="school_city" required>
                                            <option value="">Select or type city</option>
                                            @foreach($cities as $city)
                                            <option value="{{ $city }}" {{ old('school_city') == $city ? 'selected' : '' }}>{{ $city }}</option>
                                            @endforeach
                                            @if(old('school_city') && !$cities->contains(old('school_city')))
                                            <option value="{{ old('school_city') }}" selected>{{ old('school_city') }}</option>
                                            @endif
                                        </select>
                                        @if ($errors->has('school_city'))
                                        <div class="input-error">
                                            {{ $errors->first('school_city') }}
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="form-group">
                                        <label for="school_contact" class="form-label">Contact Number</label>
                                        <input id="school_contact" class="form-control" type="tel" name="school_contact" value="{{ old('school_contact') }}" placeholder="Enter contact number">
                                        @if ($errors->has('school_contact'))
                                        <div class="input-error">
                                            {{ $errors->first('school_contact') }}
                                        </div>
                                        @endif
                                        <div class="form-check form-switch mt-2">
                                            <input class="form-check-input" type="checkbox" role="switch" id="school_whatsapp_enabled" name="school_whatsapp_enabled" value="1" {{ old('school_whatsapp_enabled') ? 'checked' : '' }}>
                                            <label class="form-check-label" for="school_whatsapp_enabled">
                                                <i class="fab fa-whatsapp text-success"></i> This number is also on WhatsApp
                                            </label>
                                        </div>
                                        <div id="school_whatsapp_field" class="mt-2" style="{{ old('school_whatsapp_enabled') ? '' : 'display:none;' }}">
                                            <label for="school_whatsapp" class="form-label">WhatsApp Number</label>
                                            <input id="school_whatsapp" class="form-control" type="tel" name="school_whatsapp" value="{{ old('school_whatsapp') }}" placeholder="e.g., 0300 1234567">
                                            <small class="text-muted">Parents will see a WhatsApp button on your school card.</small>
                                            @if ($errors->has('school_whatsapp'))
                                            <div class="input-error">
                                                {{ $errors->first('school_whatsapp') }}
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- Step 2: School Details -->
                        <div class="form-step" data-step="2">
                            <h3 style="margin-bottom: 1.5rem; color: #1a1a1a;">School Details</h3>

                            <div class="form-group">
                                <label for="school_description" class="form-label">School Description</label>
                                <textarea id="school_description" class="form-control" name="school_description" rows="4" placeholder="Describe your school">{{ old('school_description') }}</textarea>
                                @if ($errors->has('school_description'))
                                <div class="input-error">
                                    {{ $errors->first('school_description') }}
                                </div>
                                @endif
                            </div>

                            <div class="form-group">
                                <label for="school_facilities" class="form-label">Facilities</label>
                                <textarea id="school_facilities" class="form-control" name="school_facilities" rows="3" placeholder="e.g., Library, Sports Ground, Science Lab, Computer Lab">{{ old('school_facilities') }}</textarea>
                                @if ($errors->has('school_facilities'))
                                <div class="input-error">
                                    {{ $errors->first('school_facilities') }}
                                </div>
                                @endif
                            </div>

                            <div class="row">
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="form-group">
                                        <label for="school_gender_type" class="form-label">School type (gender) *</label>
                                        <select id="school_gender_type" class="form-control" name="school_gender_type" required>
                                            <option value="">Select gender type</option>
                                            <option value="girls" {{ old('school_gender_type') == 'girls' ? 'selected' : '' }}>Girls</option>
                                            <option value="boys" {{ old('school_gender_type') == 'boys' ? 'selected' : '' }}>Boys</option>
                                            <option value="co-education" {{ old('school_gender_type') == 'co-education' ? 'selected' : '' }}>Co-Education</option>
                                            <option value="separate-campuses" {{ old('school_gender_type') == 'separate-campuses' ? 'selected' : '' }}>Boys &amp; Girls (Separate Campuses)</option>
                                        </select>
                                        @if ($errors->has('school_gender_type'))
                                        <div class="input-error">
                                            {{ $errors->first('school_gender_type') }}
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="form-group">
                                        <label for="school_ownership_type" class="form-label">School type (ownership) *</label>
                                        <select id="school_ownership_type" class="form-control" name="school_ownership_type" required>
                                            <option value="">Select ownership type</option>
                                            <option value="private" {{ old('school_ownership_type') == 'private' ? 'selected' : '' }}>Private</option>
                                            <option value="government" {{ old('school_ownership_type') == 'government' ? 'selected' : '' }}>Government</option>
                                            <option value="semi-government" {{ old('school_ownership_type') == 'semi-government' ? 'selected' : '' }}>Semi-Government</option>
                                            <option value="ngo" {{ old('school_ownership_type') == 'ngo' ? 'selected' : '' }}>NGO</option>
                                        </select>
                                        @if ($errors->has('school_ownership_type'))
                                        <div class="input-error">
                                            {{ $errors->first('school_ownership_type') }}
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="form-group">
                                        <label for="school_website" class="form-label">Website</label>
                                        <input id="school_website" class="form-control" type="url" name="school_website" value="{{ old('school_website') }}" placeholder="https://">
                                        @if ($errors->has('school_website'))
                                        <div class="input-error">
                                            {{ $errors->first('school_website') }}
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- Step 3: Admin Account & Fees -->
                        <div class="form-step" data-step="3">
                            <h3 style="margin-bottom: 1.5rem; color: #1a1a1a;">Admin Account & Fees</h3>

                            <div class="row">
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="form-group">
                                        <label for="admin_name" class="form-label">Admin Name *</label>
                                        <input id="admin_name" class="form-control" type="text" name="admin_name" value="{{ old('admin_name') }}" required placeholder="Enter admin full name">
                                        @if ($errors->has('admin_name'))
                                        <div class="input-error">
                                            {{ $errors->first('admin_name') }}
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="form-group">
                                        <label for="admin_email" class="form-label">Admin Email *</label>
                                        <input id="admin_email" class="form-control" type="email" name="admin_email" value="{{ old('admin_email') }}" required placeholder="Enter admin email">
                                        @if ($errors->has('admin_email'))
                                        <div class="input-error">
                                            {{ $errors->first('admin_email') }}
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="form-group">
                                        <label for="admin_password" class="form-label">Admin Password *</label>
                                        <input id="admin_password" class="form-control" type="password" name="admin_password" required placeholder="Create admin password">
                                        @if ($errors->has('admin_password'))
                                        <div class="input-error">
                                            {{ $errors->first('admin_password') }}
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <div class="form-group">
                                        <label for="admin_password_confirmation" class="form-label">Confirm Admin Password *</label>
                                        <input id="admin_password_confirmation" class="form-control" type="password" name="admin_password_confirmation" required placeholder="Confirm admin password">
                                    </div>
                                </div>
                            </div>

                            <!-- Fees Structure Type -->
                            <div class="form-group">
                                <label class="form-label">Fee Structure Type *</label>
                                <div class="fee-structure-toggle" style="margin-bottom: 1rem;">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="fee_structure_type" id="fee_fixed" value="fixed" {{ old('fee_structure_type', 'fixed') == 'fixed' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="fee_fixed">
                                            Fixed Structure (Regular/Discounted Fees)
                                        </label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="fee_structure_type" id="fee_class_wise" value="class_wise" {{ old('fee_structure_type') == 'class_wise' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="fee_class_wise">
                                            Class-wise Structure
                                        </label>
                                    </div>
                                </div>
                                @if ($errors->has('fee_structure_type'))
                                <div class="input-error">
                                    {{ $errors->first('fee_structure_type') }}
                                </div>
                                @endif
                            </div>

                            <!-- Fixed Fee Structure Fields -->
                            <div id="fixed_fee_structure" class="fee-structure-section" style="{{ old('fee_structure_type', 'fixed') == 'fixed' ? '' : 'display: none;' }}">
                                <div class="row">
                                    <div class="col-12 col-md-6 col-lg-4">
                                        <div class="form-group">
                                            <label for="regular_fees" class="form-label">Regular Fees</label>
                                            <input id="regular_fees" class="form-control" type="text" name="regular_fees" value="{{ old('regular_fees') }}" step="0.01" placeholder="0.00">
                                            @if ($errors->has('regular_fees'))
                                            <div class="input-error">
                                                {{ $errors->first('regular_fees') }}
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6 col-lg-4">
                                        <div class="form-group">
                                            <label for="discounted_fees" class="form-label">Discounted Fees</label>
                                            <input id="discounted_fees" class="form-control" type="text" name="discounted_fees" value="{{ old('discounted_fees') }}" step="0.01" placeholder="0.00">
                                            @if ($errors->has('discounted_fees'))
                                            <div class="input-error">
                                                {{ $errors->first('discounted_fees') }}
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6 col-lg-4">
                                        <div class="form-group">
                                            <label for="admission_fees" class="form-label">Admission Fees</label>
                                            <input id="admission_fees" class="form-control" type="number" name="admission_fees" value="{{ old('admission_fees') }}" step="0.01" placeholder="0.00">
                                            @if ($errors->has('admission_fees'))
                                            <div class="input-error">
                                                {{ $errors->first('admission_fees') }}
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Class-wise Fee Structure Fields -->
                            <div id="class_wise_fee_structure" class="fee-structure-section" style="{{ old('fee_structure_type') == 'class_wise' ? '' : 'display: none;' }}">
                                <div class="form-group">
                                    <label class="form-label">Class-wise Fees *</label>
                                    <div id="fees-container">
                                        <div class="fees-row" style="display: flex; gap: 10px; margin-bottom: 10px; align-items: end;">
                                            <div style="flex: 1;">
                                                <label class="form-label">Class Range</label>
                                                <input type="text" class="form-control class-range" name="class_wise_fees[0][range]" maxlength="25" placeholder="e.g., KG to 1">
                                            </div>
                                            <div style="flex: 1;">
                                                <label class="form-label">Fees</label>
                                                <input type="text" class="form-control fees-amount" name="class_wise_fees[0][amount]" maxlength="15" placeholder="e.g., 1000">
                                            </div>
                                            <button type="button" class="btn btn-danger remove-fee-row" style="display: none;">Remove</button>
                                        </div>
                                    </div>
                                    <button type="button" id="add-fee-row" class="btn btn-primary">Add Fee Entry</button>
                                    <small class="text-muted">Maximum 5 fee entries allowed</small>
                                    @if ($errors->has('class_wise_fees'))
                                    <div class="input-error">
                                        {{ $errors->first('class_wise_fees') }}
                                    </div>
                                    @endif
                                </div>
                                
                                <div class="form-group">
                                    <label for="class_wise_admission_fees" class="form-label">Admission Fees (Optional)</label>
                                    <input id="class_wise_admission_fees" class="form-control" type="number" name="admission_fees" value="{{ old('admission_fees') }}" step="0.01" placeholder="0.00">
                                    <small class="text-muted">If admission fee is same for all classes, enter it here</small>
                                    @if ($errors->has('admission_fees'))
                                    <div class="input-error">
                                        {{ $errors->first('admission_fees') }}
                                    </div>
                                    @endif
                                </div>
                            </div>

                            <div class="form-check">
                                <input id="school_terms" type="checkbox" class="form-check-input" name="school_terms" required>
                                <label for="school_terms" class="form-check-label">
                                    I confirm that all information provided is accurate and I have the authority to register this school
                                </label>
                                @if ($errors->has('school_terms'))
                                <div class="input-error">
                                    {{ $errors->first('school_terms') }}
                                </div>
                                @endif
                            </div>

                            <button type="submit" class="school-register-btn">Complete Registration</button>
                        </div>
                    </form>

                    <div class="login-link" style="margin-top: 2rem;">
                        Already have an account? <a href="{{ route('login') }}">Login now</a>
                    </div>
                </div>
    </div>
</section>

@push('scripts')
@include('website.partials.select2-assets')
<script src="{{ asset('assets/js/register.js') }}"></script>
<script>

    // Switch to the School tab when the server bounced back with school-form
    // errors or any old school-form input (single-step form now — no step
    // restoration needed, every field is always on screen).
    document.addEventListener('DOMContentLoaded', function () {
        const schoolFieldNames = [
            'school_name', 'school_email', 'school_address', 'school_city', 'school_contact',
            'school_description', 'school_facilities', 'school_gender_type', 'school_ownership_type',
            'school_website', 'admin_name', 'admin_email', 'admin_password',
            'fee_structure_type', 'regular_fees', 'discounted_fees', 'admission_fees',
            'class_wise_fees', 'school_terms'
        ];

        const errorKeys = @json($errors->keys());
        const hasBackendSchoolError = errorKeys.some(key =>
            schoolFieldNames.some(field => key === field || key.startsWith(field + '.'))
        );
        const hadSchoolInput = {{ session()->hasOldInput('school_name') || session()->hasOldInput('admin_email') ? 'true' : 'false' }};

        if (hasBackendSchoolError || hadSchoolInput) {
            document.querySelector('.type-btn[data-type="school"]')?.click();
        }

        // Surface backend validation errors in the sticky summary box
        if (hasBackendSchoolError && typeof window.showSchoolErrorSummary === 'function') {
            const backendMessages = @json($errors->messages());
            const summaryErrors = [];
            Object.entries(backendMessages).forEach(([key, msgs]) => {
                const baseName = String(key).split('.')[0];
                if (!schoolFieldNames.includes(baseName)) return;
                const field = document.querySelector(`[name="${baseName}"]`)
                    || document.querySelector(`[name^="${baseName}"]`);
                const lblEl = field?.closest('.form-group')?.querySelector('.form-label, label.form-check-label');
                const label = lblEl ? lblEl.textContent.replace(/\*/g, '').trim() : baseName;
                msgs.forEach(m => summaryErrors.push({ label, message: m, fieldName: baseName }));
            });
            if (summaryErrors.length) window.showSchoolErrorSummary(summaryErrors);
        }

        // Same treatment for the Parent/Student form's backend validation errors
        const userFieldNames = ['name', 'email', 'password', 'agree_terms'];
        const hasBackendUserError = errorKeys.some(key => userFieldNames.includes(key));

        if (hasBackendUserError && typeof window.showUserErrorSummary === 'function') {
            const backendMessages = @json($errors->messages());
            const summaryErrors = [];
            Object.entries(backendMessages).forEach(([key, msgs]) => {
                if (!userFieldNames.includes(key)) return;
                const field = document.querySelector(`#userRegistration [name="${key}"]`);
                const lblEl = field?.closest('.form-group')?.querySelector('.form-label, label.form-check-label');
                const label = lblEl ? lblEl.textContent.replace(/\*/g, '').trim() : key;
                msgs.forEach(m => summaryErrors.push({ label, message: m, fieldName: key }));
            });
            if (summaryErrors.length) window.showUserErrorSummary(summaryErrors);
        }
    });

    // WhatsApp toggle — reveals the WhatsApp number input and pre-fills it from the contact number
    document.addEventListener('DOMContentLoaded', function () {
        const waToggle = document.getElementById('school_whatsapp_enabled');
        const waField = document.getElementById('school_whatsapp_field');
        const waInput = document.getElementById('school_whatsapp');
        const contactInput = document.getElementById('school_contact');
        if (!waToggle || !waField || !waInput || !contactInput) return;

        waToggle.addEventListener('change', function () {
            waField.style.display = this.checked ? '' : 'none';
            if (this.checked && !waInput.value) {
                waInput.value = contactInput.value.split('\n')[0].trim();
            }
        });
    });

    // Fee Structure Toggle
    document.addEventListener('DOMContentLoaded', function() {
        const feeFixedRadio = document.getElementById('fee_fixed');
        const feeClassWiseRadio = document.getElementById('fee_class_wise');
        const fixedFeeSection = document.getElementById('fixed_fee_structure');
        const classWiseFeeSection = document.getElementById('class_wise_fee_structure');
        const regularFeesInput = document.getElementById('regular_fees');
        const discountedFeesInput = document.getElementById('discounted_fees');
        const admissionFeesInput = document.getElementById('admission_fees');
        const classWiseAdmissionFeesInput = document.getElementById('class_wise_admission_fees');

        function applyRequiredState() {
            const isClassWise = feeClassWiseRadio.checked;

            const classWiseInputs = classWiseFeeSection.querySelectorAll('.class-range, .fees-amount');
            classWiseInputs.forEach(input => {
                input.required = isClassWise;
                input.disabled = !isClassWise;
            });

            // Fixed-section inputs are optional today (no required), but disable them
            // when hidden so any future required attr won't block submission.
            const fixedInputs = fixedFeeSection.querySelectorAll('input');
            fixedInputs.forEach(input => {
                input.disabled = isClassWise;
            });
        }

        function toggleFeeSections() {
            if (feeFixedRadio.checked) {
                fixedFeeSection.style.display = 'block';
                classWiseFeeSection.style.display = 'none';

                // Clear class-wise fields when switching to fixed
                clearClassWiseFees();

                // Sync admission fees if needed
                if (classWiseAdmissionFeesInput.value) {
                    admissionFeesInput.value = classWiseAdmissionFeesInput.value;
                    classWiseAdmissionFeesInput.value = '';
                }
            } else {
                fixedFeeSection.style.display = 'none';
                classWiseFeeSection.style.display = 'block';

                // Clear fixed fields when switching to class-wise
                regularFeesInput.value = '';
                discountedFeesInput.value = '';

                // Sync admission fees if needed
                if (admissionFeesInput.value) {
                    classWiseAdmissionFeesInput.value = admissionFeesInput.value;
                    admissionFeesInput.value = '';
                }
            }

            applyRequiredState();
        }

        function clearClassWiseFees() {
            const container = document.getElementById('fees-container');
            const rows = container.querySelectorAll('.fees-row');
            for (let i = 1; i < rows.length; i++) {
                rows[i].remove();
            }
            // Clear the first row
            const firstRow = rows[0];
            if (firstRow) {
                firstRow.querySelector('.class-range').value = '';
                firstRow.querySelector('.fees-amount').value = '';
            }
        }

        // Dynamic fees functionality
        let feeRowCount = 1;

        // Populate existing data
        const existingFees = @json(old('class_wise_fees', []));
        if (existingFees && existingFees.length > 0) {
            populateFees(existingFees);
        }

        function populateFees(fees) {
            const container = document.getElementById('fees-container');
            container.innerHTML = ''; // Clear existing
            feeRowCount = 0;

            fees.forEach((fee, index) => {
                const row = document.createElement('div');
                row.className = 'fees-row';
                row.style = 'display: flex; gap: 10px; margin-bottom: 10px; align-items: end;';
                row.innerHTML = `
                    <div style="flex: 1;">
                        <input type="text" class="form-control class-range" name="class_wise_fees[${index}][range]" maxlength="25" placeholder="e.g., KG to 1" value="${fee.range || ''}">
                    </div>
                    <div style="flex: 1;">
                        <input type="text" class="form-control fees-amount" name="class_wise_fees[${index}][amount]" maxlength="15" placeholder="e.g., 1000" value="${fee.amount || ''}">
                    </div>
                    <button type="button" class="btn btn-danger remove-fee-row" ${fees.length <= 1 ? 'style="display: none;"' : ''}>Remove</button>
                `;
                container.appendChild(row);
                feeRowCount++;
            });
            applyRequiredState();
        }

        document.getElementById('add-fee-row').addEventListener('click', function() {
            if (feeRowCount >= 5) {
                alert('Maximum 5 fee entries allowed');
                return;
            }

            const container = document.getElementById('fees-container');
            const newRow = document.createElement('div');
            newRow.className = 'fees-row';
            newRow.style = 'display: flex; gap: 10px; margin-bottom: 10px; align-items: end;';
            newRow.innerHTML = `
                <div style="flex: 1;">
                    <input type="text" class="form-control class-range" name="class_wise_fees[${feeRowCount}][range]" maxlength="25" placeholder="e.g., KG to 1">
                </div>
                <div style="flex: 1;">
                    <input type="text" class="form-control fees-amount" name="class_wise_fees[${feeRowCount}][amount]" maxlength="15" placeholder="e.g., 1000">
                </div>
                <button type="button" class="btn btn-danger remove-fee-row">Remove</button>
            `;
            container.appendChild(newRow);
            feeRowCount++;
            applyRequiredState();

            // Show remove button on first row if more than one
            if (feeRowCount > 1) {
                document.querySelector('.remove-fee-row').style.display = 'block';
            }
        });

        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-fee-row')) {
                e.target.closest('.fees-row').remove();
                feeRowCount--;

                // Hide remove button if only one row left
                if (feeRowCount <= 1) {
                    const removeButtons = document.querySelectorAll('.remove-fee-row');
                    removeButtons.forEach(btn => btn.style.display = 'none');
                }

                // Renumber the names
                const rows = document.querySelectorAll('.fees-row');
                rows.forEach((row, index) => {
                    const rangeInput = row.querySelector('.class-range');
                    const amountInput = row.querySelector('.fees-amount');
                    rangeInput.name = `class_wise_fees[${index}][range]`;
                    amountInput.name = `class_wise_fees[${index}][amount]`;
                });
            }
        });

        // Add event listeners
        if (feeFixedRadio && feeClassWiseRadio) {
            feeFixedRadio.addEventListener('change', toggleFeeSections);
            feeClassWiseRadio.addEventListener('change', toggleFeeSections);
            
            // Initialize on page load
            toggleFeeSections();
        }

        // Sync admission fees between both sections
        if (admissionFeesInput && classWiseAdmissionFeesInput) {
            admissionFeesInput.addEventListener('input', function() {
                if (feeFixedRadio.checked) {
                    classWiseAdmissionFeesInput.value = this.value;
                }
            });

            classWiseAdmissionFeesInput.addEventListener('input', function() {
                if (feeClassWiseRadio.checked) {
                    admissionFeesInput.value = this.value;
                }
            });
        }
    });

</script>
@endpush
@endsection
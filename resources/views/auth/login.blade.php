@extends('website.layout.app')

{{-- [SK-SEO-006 | 2026-12-16] auth page: unique title aur noindex,follow; layout ka generic title/description/og band (canonical layout se) --}}
@php
    $pageSetsOwnMeta = true;
@endphp

@push('meta')
<title>{{ __('login.meta_title') }}</title>
<meta name="robots" content="noindex,follow">
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/global.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/navigation.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/login.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/footer.css') }}">
@endpush

@section('content')

{{-- [SK-SEO-001 | 2026-12-15] Login ke matn lang/*/login.php se; Urdu par sirf matn rtl (about page jaisa text-rtl), layout/left-right same --}}
@php $rtlText = app()->getLocale() === 'ur' ? 'text-rtl' : ''; @endphp

<!-- ==================== LOGIN SECTION ==================== -->
<section class="login-section">
    <div class="container">
        <div class="login-container">
            <div class="login-left">
                <h2 class="{{ $rtlText }}" style="font-size: 2.5rem; font-weight: 700; margin-bottom: 1.5rem;">{{ __('login.welcome_title') }}</h2>
                <p class="{{ $rtlText }}" style="font-size: 1.2rem; margin-bottom: 2rem; opacity: 0.9;">
                    {{ __('login.welcome_text') }}
                </p>
                <div style="margin-top: 2rem;">
                    <div style="display: flex; align-items: center; margin-bottom: 1.5rem;">
                        <i class="fas fa-search" style="font-size: 1.5rem; margin-right: 1rem;"></i>
                        <div>
                            <h4 class="{{ $rtlText }}" style="margin-bottom: 0.3rem;">{{ __('login.search_title') }}</h4>
                            <p class="{{ $rtlText }}" style="opacity: 0.8;">{{ __('login.search_text') }}</p>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; margin-bottom: 1.5rem;">
                        <i class="fas fa-list" style="font-size: 1.5rem; margin-right: 1rem;"></i>
                        <div>
                            <h4 class="{{ $rtlText }}" style="margin-bottom: 0.3rem;">{{ __('login.browse_title') }}</h4>
                            <p class="{{ $rtlText }}" style="opacity: 0.8;">{{ __('login.browse_text') }}</p>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center;">
                        <i class="fas fa-handshake" style="font-size: 1.5rem; margin-right: 1rem;"></i>
                        <div>
                            <h4 class="{{ $rtlText }}" style="margin-bottom: 0.3rem;">{{ __('login.connect_title') }}</h4>
                            <p class="{{ $rtlText }}" style="opacity: 0.8;">{{ __('login.connect_text') }}</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="login-right">
                <h2 class="login-title {{ $rtlText }}">{{ __('login.login_title') }}</h2>
                <p class="login-subtitle {{ $rtlText }}">{{ __('login.login_subtitle') }}</p>

                <!-- Session Status -->
                @if (session('status'))
                <div class="auth-session-status">
                    {{ session('status') }}
                </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <!-- Email Address -->
                    <div class="form-group">
                        <label for="email" class="form-label {{ $rtlText }}">{{ __('login.email') }}</label>
                        <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="{{ __('login.email_placeholder') }}">
                        @if ($errors->has('email'))
                        <div class="input-error">
                            {{ $errors->first('email') }}
                        </div>
                        @endif
                    </div>

                    <!-- Password -->
                    <div class="form-group">
                        <label for="password" class="form-label {{ $rtlText }}">{{ __('login.password') }}</label>
                        <input id="password" class="form-control" type="password" name="password" required autocomplete="current-password" placeholder="{{ __('login.password_placeholder') }}">
                        @if ($errors->has('password'))
                        <div class="input-error">
                            {{ $errors->first('password') }}
                        </div>
                        @endif
                    </div>

                    <!-- Remember Me -->
                    <div class="form-check">
                        <input id="remember_me" type="checkbox" class="form-check-input" name="remember">
                        <label for="remember_me" class="form-check-label {{ $rtlText }}">{{ __('login.remember') }}</label>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                        @if (Route::has('password.request'))
                        <a class="forgot-password {{ $rtlText }}" href="{{ route('password.request') }}">
                            {{ __('login.forgot') }}
                        </a>
                        @endif

                        <button type="submit" class="login-btn">
                            {{ __('login.submit') }}
                        </button>
                    </div>
                </form>

                <div class="auth-divider"><span>{{ __('login.or') }}</span></div>

                <a href="{{ route('auth.google.redirect') }}" class="google-btn">
                    <img src="{{ asset('assets/images/google-icon.svg') }}" alt="" width="18" height="18">
                    {{ __('login.google') }}
                </a>

                <div class="register-link {{ $rtlText }}">
                    {{ __('login.no_account') }} <a href="{{ route('register') }}">{{ __('login.register_now') }}</a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
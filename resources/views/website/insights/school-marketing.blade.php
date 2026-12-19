@extends('website.layout.app')

{{-- [SK-SEO-006 | 2026-12-16] page apna poora meta/canonical @push('meta') se deta hai: layout ka generic title/description/og/canonical double na ho --}}
@php
    $pageSetsOwnMeta = true;
    $pageSetsOwnCanonical = true;
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/global.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/navigation.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/footer.css') }}" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="{{ asset('assets/css/footer.css') }}"></noscript>
<style>
    /* ==================== INSIGHTS HERO SECTION (compact, unified) ==================== */
    .insights-hero-section {
    position: relative;
    min-height: 200px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--color-primary);
    overflow: hidden;
    padding: var(--space-8) var(--space-4);
    }

    .insights-hero-section::before,
    .insights-hero-section::after {
    content: '';
    position: absolute;
    width: 80px;
    height: 80px;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-opacity='0.08' stroke-width='2'%3E%3Cpath d='M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z'/%3E%3Cpath d='M12 22V12'/%3E%3Cpath d='M9 10.5l3-1.5 3 1.5'/%3E%3C/svg%3E") no-repeat center;
    background-size: contain;
    animation: insights-hero-float 6s ease-in-out infinite;
    opacity: 0.9;
    }

    .insights-hero-section::before {
    top: 10%;
    left: 5%;
    }

    .insights-hero-section::after {
    bottom: 15%;
    right: 8%;
    animation-delay: 2s;
    }

    @keyframes insights-hero-float {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-12px);
    }
    }

    .insights-hero-content {
    text-align: center;
    color: var(--color-white);
    z-index: 1;
    padding: var(--space-4);
    width: 100%;
    max-width: 800px;
    display: flex;
    flex-direction: column;
    align-items: center;
    }

    .insights-hero-title {
    font-size: var(--font-size-4xl);
    font-weight: var(--font-weight-extrabold);
    margin-bottom: var(--space-7);
    color: var(--color-white);
    text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.3);
    }

    .insights-hero-subheading {
    font-size: var(--font-size-base);
    margin: 0;
    opacity: 0.95;
    max-width: 600px;
    line-height: var(--line-height-relaxed);
    color: var(--color-white);
    }

    @media (min-width: 768px) {
    .insights-hero-section {
        min-height: 220px;
    }
    .insights-hero-subheading {
        font-size: var(--font-size-lg);
    }
    }

    @media (max-width: 576px) {
    .insights-hero-section {
        min-height: 180px;
        padding: var(--space-6) var(--space-4);
    }
    .insights-hero-title {
        font-size: var(--font-size-2xl);
    }
    .insights-hero-subheading {
        font-size: var(--font-size-sm);
    }
    }
    .insights-content { padding: 60px 0; }
    .insights-content h2 { margin-top: 2rem; color: #1f2937; }
    .insights-content p { color: #4b5563; line-height: 1.75; }
    .read-more-btn { display: inline-flex; align-items: center; gap: .5rem; margin-top: 1.5rem; padding: .65rem 1.2rem; border-radius: 999px; border: 2px solid #3c096c; color: #3c096c; background: #fff; font-weight: 700; text-decoration: none; }
    .read-more-btn:hover { background: #3c096c; color: #fff; }
</style>
@endpush

@push('meta')
<title>Connecting Schools, Parents & Students in Pakistan | SKOOLYST Insights</title>
<meta name="description" content="How Skoolyst helps parents find the best schools in Pakistan, explore detailed profiles, read real reviews and connect with educational institutions on one smart platform.">
<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:type" content="article">
<meta property="og:site_name" content="SKOOLYST Pakistan">
<meta property="og:title" content="Connecting Schools, Parents & Students in Pakistan | SKOOLYST Insights">
<meta property="og:description" content="How Skoolyst helps parents find the best schools in Pakistan, explore detailed profiles, read real reviews and connect with educational institutions.">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ asset('assets/assets/hero1.png') }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@skoolystpk">
<meta name="twitter:title" content="Connecting Schools, Parents & Students in Pakistan | SKOOLYST Insights">
<meta name="twitter:description" content="Skoolyst simplifies the school search process — discover, compare and connect with schools across Pakistan.">
<meta name="twitter:image" content="{{ asset('assets/assets/hero1.png') }}">
{{-- [SK-SEC-018 | 2026-12-19] JSON-LD ab JsonLd::encode se (JSON_HEX_TAG): value mein `</script>` aaye to bhi script se bahar nahi nikalta --}}
<script type="application/ld+json">
{!! \App\Support\JsonLd::encode([
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => 'Connecting Schools, Parents & Students in Pakistan',
    'description' => 'How Skoolyst helps parents find the best schools in Pakistan, explore detailed profiles, read real reviews and connect with educational institutions on one smart platform.',
    'url' => url()->current(),
    'datePublished' => '2024-01-01',
    'publisher' => [
        '@type' => 'Organization',
        'name' => 'SKOOLYST Pakistan',
        'url' => url('/'),
        'logo' => ['@type' => 'ImageObject', 'url' => asset('assets/images/logo.png')],
    ],
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => url()->current()],
]) !!}
</script>
<script type="application/ld+json">
{!! \App\Support\JsonLd::encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('website.home')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Insights', 'item' => url('/about') . '#blog'],
        ['@type' => 'ListItem', 'position' => 3, 'name' => 'Connecting Schools, Parents & Students', 'item' => url()->current()],
    ],
]) !!}
</script>
@endpush

@section('content')
<!-- ==================== INSIGHTS HERO SECTION (compact, unified) ==================== -->
<section class="insights-hero-section" id="insights-hero">
    <div class="insights-hero-content">
        <h1 class="insights-hero-title">Connecting Schools, Parents & Students</h1>
        <p class="insights-hero-subheading">
            Skoolyst is a smart platform designed to help parents find the best schools, explore detailed information, and connect with educational institutions and transparently.
        </p>
    </div>
</section>

<section class="container insights-content">
    <p>Skoolyst aims to simplify the education search process by bringing schools, parents, and students onto a single platform. From discovering nearby schools to reading reviews and accessing learning resources, everything is available in one place.</p>

    <h2>1. Find Schools </h2>
    <p>Parents can search schools based on location, categories, and preferences. Each school profile provides complete details including facilities, courses, and contact information to help make informed decisions.</p>

    <h2>2. Reviews & Ratings System</h2>
    <p>Users can share their experiences by giving reviews and ratings. This helps other parents understand the quality of education and environment before selecting a school.</p>

    <h2>3. Student Learning Support (MCQs System)</h2>
    <p>Skoolyst provides an MCQs-based learning system where students can practice questions, improve their knowledge, and prepare for exams effectively.</p>

    <h2>4. Awareness & Information Sharing</h2>
    <p>The platform promotes awareness by allowing schools to share updates, announcements, and important educational information with parents and students.</p>

    <h2>5. Upcoming Education E-Commerce</h2>
    <p>Soon, Skoolyst will introduce an e-commerce system where users can buy school and educational items , making it a complete education ecosystem.</p>

    <a class="read-more-btn" href="{{ route('about') }}">← Back to Latest Insights</a>
</section>
@endsection
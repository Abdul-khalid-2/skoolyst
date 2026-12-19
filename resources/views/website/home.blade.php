@extends('website.layout.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/global.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/navigation.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/home.css') }}">
{{-- footer.css is below the fold — load it without blocking first paint --}}
<link rel="stylesheet" href="{{ asset('assets/css/footer.css') }}" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="{{ asset('assets/css/footer.css') }}"></noscript>
<link rel="stylesheet" href="{{ asset('assets/css/home-inline.css') }}?v={{ filemtime(public_path('assets/css/home-inline.css')) }}">
@endpush
@push('meta')
    {{-- Preload the LCP hero image (WebP — 37KB vs 225KB PNG) so the browser fetches it before CSS/JS finish --}}
    <link rel="preload" as="image" href="{{ asset('assets/assets/hero1.webp') }}" fetchpriority="high" type="image/webp">
    <title>Find & Compare the Best Schools in Pakistan | SKOOLYST</title>
    <meta name="description" content="Discover, explore, and compare schools in Pakistan with SKOOLYST. Search by country, city, curriculum, and type to find the perfect school for your child anywhere in the world.">
    <meta name="keywords" content="best schools in Pakistan, international schools, global school search, O Level schools, Montessori schools, A Level schools, IB schools, school admissions, compare schools">
    <!-- Open Graph for social sharing -->
    <meta property="og:title" content="Find & Compare the Best Schools in Pakistan | SKOOLYST">
    <meta property="og:description" content="Discover and compare schools around the world by location, curriculum, and type with SKOOLYST.">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:image" content="{{ asset('assets/assets/hero1.png') }}">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Find & Compare the Best Schools in Pakistan | SKOOLYST">
    <meta name="twitter:description" content="Discover and compare schools around the world by location, curriculum, and type with SKOOLYST.">
    <meta name="twitter:image" content="{{ asset('assets/assets/hero1.png') }}">

    <!-- Schema.org JSON-LD -->
{{-- [SK-SEC-018 | 2026-12-19] JSON-LD ab JsonLd::encode se (JSON_HEX_TAG): value mein `</script>` aaye to bhi script se bahar nahi nikalta --}}
    <script type="application/ld+json">
    @php
        // [SK-SEO-009 | 2026-12-19] ab @graph: WebPage + top-level ItemList + (layout wala) Organization ka reference; logo ka ghalat path (404) bhi theek
        $jsonLd = [
            '@type' => 'WebPage',
            '@id' => url('/') . '#webpage',
            'url' => url('/'),
            'name' => 'Find Best Schools in Pakistan',
            'description' => 'Search and compare top schools in Pakistan by location, curriculum, and reviews.',
            'publisher' => ['@id' => url('/') . '#organization'],
            'mainEntity' => [
                '@type' => 'ItemList',
                'itemListElement' => []
            ],
        ];
        
        // Add schools to the itemListElement if they exist
        if(isset($schools) && count($schools) > 0) {
            foreach ($schools as $index => $school) {
                $jsonLd['mainEntity']['itemListElement'][] = [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'url' => route('browseSchools.show', $school['slug'] ?? $school['uuid'] ?? $school->slug ?? $school->uuid),
                    'name' => $school['name'] ?? $school->name,
                    'image' => isset($school['banner_image']) ? asset('website/'.$school['banner_image']) : (isset($school->banner_image) ? asset('website/'.$school->banner_image) : asset('assets/images/default-school.jpg')),
                    'address' => $school['location'] ?? ($school->city ?? 'Location not specified'),
                    'aggregateRating' => [
                        '@type' => 'AggregateRating',
                        'ratingValue' => number_format($school['rating'] ?? ($school->reviews->avg('rating') ?? 0), 1),
                        'reviewCount' => $school['review_count'] ?? ($school->reviews->count() ?? 0),
                    ],
                ];
            }
        }
        // [SK-SEO-009 | 2026-12-19] ItemList ko alag node banao, WebPage us ka @id se reference de
        $itemList = ['@id' => url('/') . '#schools'] + $jsonLd['mainEntity'];
        $jsonLd['mainEntity'] = ['@id' => url('/') . '#schools'];
        $jsonLdGraph = ['@context' => 'https://schema.org', '@graph' => [$jsonLd, $itemList]];
    @endphp
    {!! \App\Support\JsonLd::encode($jsonLdGraph) !!}
    </script>
@endpush

@section('content')
@include('website.home.partials.hero-search')
@include('website.partials.advertisement-board', ['placement' => 'home'])
@include('website.home.partials.filters', ['cities' => $cities, 'schoolGenderTypes' => $schoolGenderTypes, 'schoolOwnershipTypes' => $schoolOwnershipTypes, 'curriculums' => $curriculums])
@include('website.home.partials.school-directory', ['schools' => $schools])
@include('website.home.partials.testimonials', ['testimonials' => $testimonials])
@include('website.home.partials.cta')


@push('testemonial')
@include('website.home.partials.testimonial-form')

@endpush

@push('scripts')
@include('website.partials.select2-assets')
<script src="{{ asset('assets/js/home.js') }}" defer></script>
<script src="{{ asset('assets/js/home-testimonial-form.js') }}?v={{ filemtime(public_path('assets/js/home-testimonial-form.js')) }}" defer></script>
@endpush

@endsection
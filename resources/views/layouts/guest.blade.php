<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- [SK-SEO-006 | 2026-12-16] guest layout sirf confirm-password/verify-email ke liye: unique title (slot) aur noindex,follow --}}
        <title>{{ $title ?? config('app.name', 'Laravel') }}</title>
        <meta name="robots" content="noindex,follow">

        <!-- Figtree: self-hosted (all @font-face use font-display: swap — see public/assets/css/fonts-figtree.css) -->
        <link rel="stylesheet" href="{{ asset('assets/css/fonts-figtree.css') }}">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100 dark:bg-gray-900">
            <div>
                <a href="/">
                    <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white dark:bg-gray-800 shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>

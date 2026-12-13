<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'Aarem Online Educational Academy — Learn Smart. Achieve More.')</title>
    <meta name="description" content="@yield('meta_description', 'Aarem Online Educational Academy: online tuition for Class 8–12 (SEE & +2), Bachelor and Master level students (BBA, BBM, BIM, BBS, MBA, MBS) in Nepal — live classes till board exam, recorded lectures, study material and old question solutions by lecturer Ram Khadka. Learn Smart. Achieve More.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:site_name" content="Aarem Online Educational Academy">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', 'Aarem Online Educational Academy — Learn Smart. Achieve More.')">
    <meta property="og:description" content="@yield('meta_description', 'Online tuition for Class 8–12 (SEE & +2), BBA, BBM, BIM, MBA and MBS students in Nepal. Learn Smart. Achieve More.')">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta property="og:image" content="@yield('og_image', asset('images/hero-teacher.svg'))">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'Aarem Online Educational Academy — Learn Smart. Achieve More.')">
    <meta name="twitter:description" content="@yield('meta_description', 'Online tuition for Class 8–12 (SEE & +2), BBA, BBM, BIM, MBA and MBS students in Nepal. Learn Smart. Achieve More.')">
    <meta name="twitter:image" content="@yield('og_image', asset('images/hero-teacher.svg'))">
    <meta name="theme-color" content="#5A4BDA">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    @if (config('analytics.google_site_verification'))
        <meta name="google-site-verification" content="{{ config('analytics.google_site_verification') }}">
    @endif
    <x-structured-data />
    <link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body>
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:px-4 focus:py-2">Skip to content</a>
    <x-header />
    <main id="main">
        @if (session('success'))
            <div class="wrap pt-5" role="status">
                <p class="rounded-xl bg-success/10 px-4 py-3 text-[15px] font-medium text-success">{{ session('success') }}</p>
            </div>
        @endif
        @if (session('error'))
            <div class="wrap pt-5" role="alert">
                <p class="rounded-xl bg-accent/15 px-4 py-3 text-[15px] font-medium text-heading">{{ session('error') }}</p>
            </div>
        @endif
        @yield('content')
    </main>
    <x-footer />
    <x-whatsapp-button />
    <x-enquiry-modal />
    @if (config('analytics.ga_measurement_id'))
        {{-- Google Analytics 4, only when GA_MEASUREMENT_ID is set --}}
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ config('analytics.ga_measurement_id') }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', @json(config('analytics.ga_measurement_id')));
        </script>
    @endif
</body>
</html>

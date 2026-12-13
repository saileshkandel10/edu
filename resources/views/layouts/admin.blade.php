<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') · Aarem Admin</title>
    <link rel="icon" href="{{ asset('images/logo.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas text-ink">
@php
    $nav = [
        ['Dashboard', 'admin.dashboard', '▦'],
        ['Courses', 'admin.courses.index', '🎓'],
        ['Chapters', 'admin.chapters.index', '📑'],
        ['Lessons', 'admin.lessons.index', '▶️'],
        ['Curriculum', 'admin.curriculum.index', '🧭'],
        ['Live Classes', 'admin.live-classes.index', '🔴'],
        ['Class Timetable', 'admin.live-classes.timetable', '🗓️'],
        ['Teachers', 'admin.teachers.index', '🧑‍🏫'],
        ['Degree Levels', 'admin.levels.index', '🎓'],
        ['Programs', 'admin.programs.index', '🧭'],
        ['Semesters', 'admin.semesters.index', '🔢'],
        ['Subjects', 'admin.subjects.index', '📐'],
        ['Study Materials', 'admin.materials.index', '📚'],
        ['Articles', 'admin.articles.index', '📰'],
        ['Testimonials', 'admin.testimonials.index', '💬'],
        ['FAQs', 'admin.faqs.index', '❓'],
        ['Enrolments', 'admin.enrolments.index', '📝'],
        ['Orders', 'admin.orders.index', '🧾'],
        ['Coupons', 'admin.coupons.index', '🎟️'],
        ['Students', 'admin.students.index', '🧑‍🎓'],
        ['Enquiries', 'admin.enquiries.index', '✉️'],
        ['Site Settings', 'admin.settings.index', '⚙️'],
    ];
    $current = request()->route()?->getName() ?? '';
@endphp
<div class="flex min-h-screen" x-data="{ sidebar: false }">
    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full bg-navy text-white transition-transform lg:static lg:translate-x-0"
           :class="sidebar ? 'translate-x-0' : ''">
        <div class="flex items-center gap-3 px-5 py-5">
            <img src="{{ asset('images/logo.svg') }}" alt="Aarem" class="h-10 w-10">
            <div>
                <p class="font-heading text-lg font-extrabold leading-tight">Aarem</p>
                <p class="caption text-white/60">Admin Panel</p>
            </div>
        </div>
        <nav class="space-y-1 px-3 pb-6" aria-label="Admin">
            @foreach ($nav as [$label, $route, $icon])
                @php $active = str_starts_with($current, str_replace('.index', '', $route)) && $route !== 'admin.dashboard' || $current === $route; @endphp
                <a href="{{ route($route) }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-semibold transition {{ $active ? 'bg-primary text-white' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                    <span aria-hidden="true">{{ $icon }}</span> {{ $label }}
                    @if ($label === 'Enquiries')
                        @php $newEnquiries = \App\Models\Enquiry::where('status', 'new')->count(); @endphp
                        @if ($newEnquiries > 0)
                            <span class="ml-auto rounded-full bg-accent px-2 py-0.5 text-xs font-bold text-navy">{{ $newEnquiries }}</span>
                        @endif
                    @endif
                    @if ($label === 'Orders')
                        @php $pendingVerify = \App\Models\Order::where('status', 'pending_verification')->count(); @endphp
                        @if ($pendingVerify > 0)
                            <span class="ml-auto rounded-full bg-accent px-2 py-0.5 text-xs font-bold text-navy">{{ $pendingVerify }}</span>
                        @endif
                    @endif
                    @if ($label === 'Enrolments')
                        @php $pendingEnrolments = \App\Models\Enrolment::where('status', 'pending')->count(); @endphp
                        @if ($pendingEnrolments > 0)
                            <span class="ml-auto rounded-full bg-accent px-2 py-0.5 text-xs font-bold text-navy">{{ $pendingEnrolments }}</span>
                        @endif
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="px-5 pb-6">
            <a href="{{ route('home') }}" class="caption text-white/60 underline hover:text-white">← View public website</a>
        </div>
    </aside>
    <div class="fixed inset-0 z-30 bg-navy/50 lg:hidden" x-show="sidebar" x-cloak @click="sidebar = false"></div>

    {{-- Main --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-line bg-white px-4 py-3 sm:px-6">
            <button type="button" class="rounded-lg border border-line px-3 py-2 text-sm font-semibold lg:hidden"
                    @click="sidebar = !sidebar" aria-label="Toggle menu">☰</button>
            <h1 class="font-heading text-xl font-bold">@yield('heading', 'Dashboard')</h1>
            <div class="ml-auto flex items-center gap-3">
                <span class="caption hidden text-muted sm:block">{{ auth()->user()->name }} · {{ ucfirst(auth()->user()->role) }}</span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="btn rounded-xl border border-line px-4 py-2 hover:border-primary hover:text-primary">Log out</button>
                </form>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6">
            @if (session('success'))
                <div class="mb-5 rounded-xl border border-success/30 bg-success/10 px-4 py-3 text-sm font-semibold text-success" role="status">
                    {{ session('success') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    <p class="font-bold">Please fix the following:</p>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="border-t border-line bg-white px-6 py-4">
            <p class="caption text-muted">Aarem custom Blade admin · Bachelor/Master programs · Meeting links are private and never shown publicly.</p>
        </footer>
    </div>
</div>
</body>
</html>

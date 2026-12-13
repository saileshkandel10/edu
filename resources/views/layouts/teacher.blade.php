<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Teacher Dashboard') · Aarem Teacher</title>
    <link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas text-ink">
@php
    $nav = [
        ['Dashboard', 'teacher.dashboard', 'dashboard'],
        ['My Courses', 'teacher.courses.index', 'graduation-cap'],
        ['Live Classes', 'teacher.live-classes.index', 'radio'],
        ['Students', 'teacher.students.index', 'users'],
        ['Study Materials', 'teacher.materials.index', 'book-open'],
        ['Earnings', 'teacher.earnings', 'wallet'],
        ['My Profile', 'teacher.profile.edit', 'user'],
    ];
    $current = request()->route()?->getName() ?? '';
@endphp
<div class="flex min-h-screen" x-data="{ sidebar: false }">
    <aside class="fixed inset-y-0 left-0 z-40 flex w-[85vw] max-w-64 -translate-x-full flex-col overflow-y-auto bg-gradient-to-b from-primary-dark via-navy to-[#372a96] text-white transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
           :class="sidebar ? 'translate-x-0' : ''">
        <div class="flex items-center gap-3 px-5 py-5">
            <img src="{{ asset('images/logo-white.svg') }}" alt="Aarem" class="h-10 w-10">
            <div>
                <p class="font-heading text-lg font-bold leading-tight">Aarem</p>
                <p class="caption text-white/60">Teacher Dashboard</p>
            </div>
        </div>
        <nav class="space-y-1 px-3 pb-6" @click="sidebar = false" aria-label="Teacher">
            @foreach ($nav as [$label, $route, $icon])
                @php $active = $current === $route || ($route !== 'teacher.dashboard' && str_starts_with($current, str_replace('.index', '', $route))); @endphp
                <a href="{{ route($route) }}"
                   class="side-link {{ $active ? 'side-link-active' : '' }}">
                    <x-icon :name="$icon" class="h-5 w-5" /> {{ $label }}
                    @if ($label === 'Students')
                        @php
                            $teacherProfile = auth()->user()->teacherProfile;
                            $pendingForTeacher = $teacherProfile
                                ? \App\Models\Enrolment::whereIn('course_id', \App\Support\TeacherAccess::courseIds($teacherProfile))->where('status', 'pending')->count()
                                : 0;
                        @endphp
                        @if ($pendingForTeacher > 0)
                            <span class="side-badge">{{ $pendingForTeacher }}</span>
                        @endif
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="px-5 pb-6">
            <a href="{{ route('home') }}" class="side-link"><x-icon name="globe" class="h-5 w-5" /> View public website</a>
        </div>
    </aside>
    <div class="fixed inset-0 z-30 bg-navy/50 lg:hidden" x-show="sidebar" x-cloak @click="sidebar = false"></div>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-line bg-white px-4 py-3 sm:px-6">
            <button type="button" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-line lg:hidden"
                    @click="sidebar = !sidebar" aria-label="Toggle menu"><x-icon name="menu" class="h-5 w-5" /></button>
            <h1 class="min-w-0 truncate font-heading text-lg font-bold sm:text-xl">@yield('heading', 'Teacher Dashboard')</h1>
            <div class="ml-auto flex items-center gap-3">
                <span class="hidden items-center gap-2.5 sm:flex">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary/10 font-heading text-sm font-bold text-primary">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="leading-tight">
                        <span class="block text-sm font-semibold text-heading">{{ auth()->user()->name }}</span>
                        <span class="caption block text-muted">Teacher</span>
                    </span>
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn flex items-center gap-2 rounded-xl border border-line px-4 py-2 hover:border-primary hover:text-primary"><x-icon name="logout" class="h-4 w-4" /> Log out</button>
                </form>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6">
            @if (session('success'))
                <div class="mb-5 rounded-xl border border-success/30 bg-success/10 px-4 py-3 text-sm font-semibold text-success" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-5 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" role="alert">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    <p class="font-bold">Please fix the following:</p>
                    <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </main>

        <footer class="border-t border-line bg-white px-6 py-4">
            <p class="caption text-muted">Aarem teacher dashboard · You manage only your own courses and classes · Meeting links stay private.</p>
        </footer>
    </div>
</div>
</body>
</html>

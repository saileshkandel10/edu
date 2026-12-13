@extends('layouts.teacher')
@section('title', 'Teacher Dashboard')
@section('heading', 'Namaste, '.$teacher->name)
@section('content')
    {{-- KPI infographics --}}
    <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        <x-kpi-card label="My courses" :value="$courses->count()" icon="graduation-cap" tone="primary"
                    :sub="$lessonsCount.' published lesson(s)'" :href="route('teacher.courses.index')" :delay="40" />
        <x-kpi-card label="Enrolled students" :value="$totalStudents" icon="users" tone="secondary"
                    :sub="$attendanceTotal.' live-class joins recorded'" :href="route('teacher.students.index')" :delay="110" />
        <x-kpi-card label="Pending enrolments" :value="$pendingCount" icon="clipboard" tone="accent"
                    :sub="$pendingCount > 0 ? 'Review now' : 'All caught up'"
                    :href="route('teacher.students.index')" :delay="180" />
        <div class="card dash-rise flex items-center gap-4 p-5" style="animation-delay: 250ms">
            <x-ring :percent="$avgPercent" :size="84" label="Average lesson completion" color="#2E6ACC" />
            <div class="min-w-0">
                <p class="text-sm font-semibold text-heading">Avg. lesson completion</p>
                <p class="caption mt-0.5 text-muted">Across your enrolled students</p>
            </div>
        </div>
    </div>

    {{-- Charts + earnings --}}
    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="card p-5 sm:p-6 xl:col-span-2">
            <h2 class="dash-section-title">
                <span class="dash-icon-tile bg-primary/10 text-primary"><x-icon name="chart" class="h-5 w-5" /></span>
                Students per Course
            </h2>
            <div class="mt-5">
                <x-bar-chart :items="$studentsBars" suffix=" students"
                             empty-text="No enrolled students yet — enrolments per course will chart here." />
            </div>
        </section>

        <section class="dash-hero relative overflow-hidden rounded-3xl p-5 text-white shadow-lg sm:p-6">
            <img src="{{ asset('images/logo-white.svg') }}" alt="" aria-hidden="true"
                 class="pointer-events-none absolute -right-4 -top-8 h-36 w-36 opacity-15">
            <div class="relative">
                <p class="caption flex items-center gap-1.5 font-semibold uppercase tracking-wider text-white/70">
                    <x-icon name="wallet" class="h-4 w-4" /> Earnings Estimate
                </p>
                @if ($earnings['share'] === null)
                    <p class="mt-3 font-heading text-2xl font-bold">Not configured</p>
                    <p class="mt-1.5 text-sm text-white/80">Revenue share not configured by academy yet.
                        Paid course total so far: NPR {{ number_format($earnings['gross']) }}.</p>
                @else
                    <p class="mt-3 font-heading text-[32px] font-bold leading-none">
                        <span x-data="countUp({{ (float) $earnings['estimate'] }}, 'NPR ')" x-text="display">NPR {{ number_format($earnings['estimate']) }}</span>
                    </p>
                    <p class="mt-2 text-sm text-white/85">
                        {{ rtrim(rtrim(number_format($earnings['share'], 1), '0'), '.') }}% of NPR {{ number_format($earnings['gross']) }} paid course total
                        · NPR {{ number_format($earnings['estimateMonth']) }} this month
                    </p>
                @endif
                <a href="{{ route('teacher.earnings') }}"
                   class="btn mt-5 inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-primary-dark hover:bg-primary-light">
                    View earnings <x-icon name="arrow-right" class="h-4 w-4" /></a>
                <p class="caption mt-3 text-white/60">Estimate only — academy settles payouts offline.</p>
            </div>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card p-5 sm:p-6">
            <h2 class="dash-section-title">
                <span class="dash-icon-tile bg-primary/10 text-primary"><x-icon name="graduation-cap" class="h-5 w-5" /></span>
                My courses
            </h2>
            <ul class="mt-4 space-y-3">
                @forelse ($courses as $course)
                    <li class="flex flex-wrap items-center gap-3 rounded-2xl border border-line px-4 py-3.5 transition hover:border-primary-light">
                        <span class="dash-icon-tile bg-primary-light/60 text-primary-dark"><x-icon name="book-open" class="h-5 w-5" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-heading">{{ $course->title }}</p>
                            <p class="caption flex items-center gap-1.5 text-muted">
                                <x-icon name="users" class="h-3.5 w-3.5" /> {{ $enrolledCounts[$course->id] ?? 0 }} enrolled
                            </p>
                        </div>
                        <x-status-pill :status="$course->status" />
                        <a href="{{ route('teacher.courses.curriculum', $course) }}" class="flex items-center gap-1.5 rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:border-primary hover:text-primary">
                            <x-icon name="layers" class="h-3.5 w-3.5" /> Curriculum</a>
                        <a href="{{ route('teacher.students.course', $course) }}" class="flex items-center gap-1.5 rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:border-primary hover:text-primary">
                            <x-icon name="users" class="h-3.5 w-3.5" /> Students</a>
                    </li>
                @empty
                    <li class="flex items-center gap-3 rounded-2xl border border-dashed border-line bg-surface px-4 py-5">
                        <span class="dash-icon-tile bg-primary/10 text-primary"><x-icon name="graduation-cap" class="h-5 w-5" /></span>
                        <p class="text-sm text-muted">No courses assigned yet. Ask the academy admin to assign your courses.</p>
                    </li>
                @endforelse
            </ul>
        </section>

        <section class="card p-5 sm:p-6">
            <div class="flex items-center gap-3">
                <h2 class="dash-section-title">
                    <span class="dash-icon-tile bg-accent/15 text-accent"><x-icon name="radio" class="h-5 w-5" /></span>
                    Upcoming live classes
                </h2>
                <a href="{{ route('teacher.live-classes.create') }}" class="btn ml-auto flex items-center gap-1.5 rounded-xl bg-primary px-4 py-2 text-sm text-white hover:bg-primary-dark">
                    <x-icon name="plus" class="h-4 w-4" /> Schedule</a>
            </div>
            <div class="dash-feed mt-3">
                @forelse ($upcoming as $class)
                    <div class="relative flex items-start gap-3.5 py-3 pl-1">
                        <span class="z-10 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-accent/15 text-accent ring-4 ring-white">
                            <x-icon name="video" class="h-4 w-4" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-heading">{{ $class->title }}</p>
                            <p class="caption text-muted">{{ $class->when_label }}@if ($class->course) · {{ $class->course->title }}@endif</p>
                        </div>
                        <span class="chip bg-surface text-muted">{{ $class->state_label }}</span>
                    </div>
                @empty
                    <div class="flex items-center gap-3 py-3 pl-1">
                        <span class="dash-icon-tile bg-surface text-muted"><x-icon name="calendar" class="h-5 w-5" /></span>
                        <p class="text-sm text-muted">No upcoming classes. Schedule your first live class.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="card p-5 sm:p-6">
            <h2 class="dash-section-title">
                <span class="dash-icon-tile bg-accent/15 text-accent"><x-icon name="clipboard" class="h-5 w-5" /></span>
                Pending enrolment requests
                @if ($pendingCount > 0)<span class="side-badge !ml-0">{{ $pendingCount }}</span>@endif
            </h2>
            <ul class="mt-4 space-y-3">
                @forelse ($pending as $enrolment)
                    <li class="flex flex-wrap items-center gap-3 rounded-2xl border border-line px-4 py-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 font-heading text-sm font-bold text-primary">
                            {{ strtoupper(substr($enrolment->user->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-heading">{{ $enrolment->user->name }}</p>
                            <p class="caption text-muted">{{ $enrolment->course->title }} · {{ $enrolment->requested_at?->timezone('Asia/Kathmandu')->format('d M, h:i A') }} NPT</p>
                        </div>
                        <x-status-pill status="pending" />
                        <a href="{{ route('teacher.students.index') }}" class="rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-dark">Review</a>
                    </li>
                @empty
                    <li class="flex items-center gap-3 rounded-2xl border border-dashed border-line bg-surface px-4 py-5">
                        <span class="dash-icon-tile bg-success/10 text-success"><x-icon name="check-circle" class="h-5 w-5" /></span>
                        <p class="text-sm text-muted">No pending requests. All caught up.</p>
                    </li>
                @endforelse
            </ul>
        </section>

        <section class="card p-5 sm:p-6">
            <h2 class="dash-section-title">
                <span class="dash-icon-tile bg-secondary/10 text-secondary"><x-icon name="history" class="h-5 w-5" /></span>
                Recent attendance
            </h2>
            <div class="dash-feed mt-3">
                @forelse ($recentAttendance as $row)
                    <div class="relative flex items-start gap-3.5 py-3 pl-1">
                        <span class="z-10 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-success/10 text-success ring-4 ring-white">
                            <x-icon name="check" class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm text-heading"><span class="font-semibold">{{ $row->user?->name }}</span>
                                <span class="text-muted">joined</span> <span class="font-semibold">{{ $row->liveClass?->title }}</span></p>
                            <p class="caption text-muted">{{ $row->joined_at->timezone('Asia/Kathmandu')->format('d M Y, h:i A') }} NPT</p>
                        </div>
                    </div>
                @empty
                    <div class="flex items-center gap-3 py-3 pl-1">
                        <span class="dash-icon-tile bg-surface text-muted"><x-icon name="users" class="h-5 w-5" /></span>
                        <p class="text-sm text-muted">Attendance appears here when students join your live classes.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endsection

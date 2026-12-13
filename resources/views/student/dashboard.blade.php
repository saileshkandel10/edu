@extends('layouts.app')
@section('title', 'Student Dashboard — Aarem')
@section('content')
<section class="section !py-8 sm:!py-10">
    <div class="wrap">
        {{-- Greeting hero card --}}
        <div class="dash-hero dash-rise relative overflow-hidden rounded-3xl p-6 text-white shadow-lg sm:p-8">
            <img src="{{ asset('images/logo-white.svg') }}" alt="" aria-hidden="true"
                 class="pointer-events-none absolute -right-6 -top-10 h-52 w-52 opacity-15">
            <span class="pointer-events-none absolute -bottom-16 right-40 h-40 w-40 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></span>
            <div class="relative flex flex-wrap items-start justify-between gap-5">
                <div class="min-w-0">
                    <p class="caption flex items-center gap-1.5 font-semibold uppercase tracking-wider text-white/70">
                        <x-icon name="sparkles" class="h-4 w-4" /> Student Dashboard
                    </p>
                    <h1 class="h-section mt-1.5 !text-white">Namaste, {{ $user->name }}</h1>
                    <p class="mt-3 flex flex-wrap items-center gap-2">
                        @if ($user->program)
                            <span class="chip bg-white/15 text-white"><x-icon name="graduation-cap" class="h-4 w-4" /> {{ $user->program->name }}</span>
                        @endif
                        @if ($user->semester_number)
                            <span class="chip bg-white/15 text-white"><x-icon name="layers" class="h-4 w-4" /> {{ \App\Models\Semester::ordinalName((int) $user->semester_number) }}</span>
                        @endif
                        @if ($user->university)
                            <span class="chip bg-white/15 text-white"><x-icon name="globe" class="h-4 w-4" /> {{ $user->university }}</span>
                        @endif
                        @if ($user->hasVerifiedEmail())
                            <span class="chip bg-success text-white"><x-icon name="shield" class="h-4 w-4" /> Email verified</span>
                        @else
                            <a href="{{ route('verification.notice') }}" class="chip bg-accent text-heading"><x-icon name="alert" class="h-4 w-4" /> Email not verified</a>
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ \App\Support\Site::whatsappUrl('Namaste Aarem Online Educational Academy, I am '.$user->name.' ('.($user->study_label ?? 'student').'). I need help with my enrolment.') }}"
                       target="_blank" rel="noopener" class="btn flex items-center gap-2 rounded-xl bg-success px-4 py-2.5 text-white hover:brightness-95">
                        <x-icon name="message" class="h-4 w-4" /> WhatsApp the Academy</a>
                    <a href="{{ route('profile.edit') }}" class="btn flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-white ring-1 ring-white/30 hover:bg-white/25">
                        <x-icon name="pencil" class="h-4 w-4" /> Edit Profile</a>
                </div>
            </div>
        </div>

        {{-- KPI infographics --}}
        <div class="mt-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
            <x-kpi-card label="Enrolled Courses" :value="$stats['enrolled']" icon="graduation-cap" tone="primary"
                        :sub="$stats['pending'] > 0 ? $stats['pending'].' request(s) pending' : 'Approved & active'"
                        :href="route('my-courses')" :delay="40" />
            <x-kpi-card label="Lessons Completed" :value="$stats['lessonsDone']" icon="play" tone="secondary"
                        :sub="$stats['lessonsTotal'] > 0 ? 'of '.$stats['lessonsTotal'].' published lessons' : 'Lessons coming soon'"
                        :delay="110" />
            <div class="card dash-rise flex items-center gap-4 p-5" style="animation-delay: 180ms">
                <x-ring :percent="$stats['overallPercent']" :size="84" label="Overall progress" />
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-heading">Overall Progress</p>
                    <p class="caption mt-0.5 text-muted">{{ $stats['lessonsTotal'] > 0 ? 'Across your enrolled courses' : 'Enrol to start tracking' }}</p>
                </div>
            </div>
            <x-kpi-card label="Upcoming Live Classes" :value="$stats['upcomingClasses']" icon="radio" tone="accent"
                        :sub="$stats['attended'] > 0 ? $stats['attended'].' class(es) attended' : 'Join from the timetable'"
                        :href="route('live-classes.index')" :delay="250" />
        </div>

        {{-- In-app notices: enrolment decisions --}}
        @foreach ($notices as $notice)
            <div class="mt-5 flex items-start gap-3 rounded-2xl border px-5 py-4 {{ $notice->status === 'approved' ? 'border-success/30 bg-success/10' : 'border-accent/50 bg-accent/10' }}" role="status">
                <span class="dash-icon-tile {{ $notice->status === 'approved' ? 'bg-success/15 text-success' : 'bg-accent/20 text-accent' }}">
                    <x-icon :name="$notice->status === 'approved' ? 'award' : 'bell'" class="h-5 w-5" />
                </span>
                <div>
                    <p class="text-[15px] font-semibold text-heading">
                        {{ $notice->status === 'approved' ? 'Enrolment approved' : 'Enrolment update' }}:
                        {{ $notice->course?->title }}
                    </p>
                    <p class="caption mt-1 text-muted">
                        {{ $notice->reviewed_at?->timezone('Asia/Kathmandu')->format('d M Y') }}
                        @if ($notice->status === 'approved') · If a fee applies and you have not paid yet, use Pay Now below or ask on WhatsApp. @endif
                        @if ($notice->note) · Note: {{ $notice->note }} @endif
                    </p>
                </div>
            </div>
        @endforeach

        {{-- Batch 7 in-app reminders: classes within 24 hours --}}
        @foreach ($classReminders ?? [] as $reminder)
            <div class="mt-5 flex items-start gap-3 rounded-2xl border border-primary/30 bg-primary/5 px-5 py-4" role="status">
                <span class="dash-icon-tile {{ $reminder->isLiveNow() ? 'bg-red-50 text-red-600' : 'bg-primary/10 text-primary' }}">
                    <x-icon :name="$reminder->isLiveNow() ? 'radio' : 'clock'" class="h-5 w-5" />
                </span>
                <div>
                    <p class="text-[15px] font-semibold text-heading">
                        {{ $reminder->isLiveNow() ? 'Live now' : 'Live class reminder' }}: {{ $reminder->title }}
                    </p>
                    <p class="caption mt-1 text-muted">{{ $reminder->when_label }}
                        · <a href="{{ route('live-classes.index') }}" class="font-semibold text-primary underline">Open timetable to join</a></p>
                </div>
            </div>
        @endforeach

        <div class="mt-8 grid gap-8 lg:grid-cols-3">
            <div class="space-y-8 lg:col-span-2">
                @if (! empty($continueLearning) && $continueLearning->isNotEmpty())
                    <section>
                        <h2 class="dash-section-title">
                            <span class="dash-icon-tile bg-primary/10 text-primary"><x-icon name="play" class="h-5 w-5" /></span>
                            Continue Learning
                        </h2>
                        <div class="mt-4 space-y-3">
                            @foreach ($continueLearning as $row)
                                <div class="card card-hover p-4 sm:p-5">
                                    <div class="flex flex-wrap items-center gap-4">
                                        <x-ring :percent="$row['progress']['percent']" :size="64"
                                                :label="($row['enrolment']->course?->title ?? 'Course').' progress'" />
                                        <div class="min-w-0 flex-1">
                                            <p class="font-semibold text-heading">{{ $row['enrolment']->course?->title }}</p>
                                            <p class="caption text-muted">{{ $row['progress']['completed'] }}/{{ $row['progress']['total'] }} lessons complete</p>
                                            <div class="mt-2.5 max-w-md">
                                                <x-progress-bar :percent="$row['progress']['percent']" tone="success" />
                                            </div>
                                        </div>
                                        @if ($row['progress']['continue'])
                                            <a href="{{ route('learn.show', [$row['enrolment']->course, $row['progress']['continue']]) }}"
                                               class="btn flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-white hover:bg-primary-dark">
                                                <x-icon name="play" class="h-4 w-4" /> {{ $row['progress']['continue']->title }}</a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if (! empty($courseBars))
                    <section class="card p-5 sm:p-6">
                        <h2 class="dash-section-title">
                            <span class="dash-icon-tile bg-secondary/10 text-secondary"><x-icon name="chart" class="h-5 w-5" /></span>
                            Lessons by Course
                        </h2>
                        <div class="mt-5">
                            <x-bar-chart :items="$courseBars" empty-text="No published lessons in your courses yet." />
                        </div>
                    </section>
                @endif

                <section>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="dash-section-title">
                            <span class="dash-icon-tile bg-primary-light/70 text-primary-dark"><x-icon name="clipboard" class="h-5 w-5" /></span>
                            My Enrolments
                        </h2>
                        <a href="{{ route('my-courses') }}" class="caption flex items-center gap-1 font-semibold text-primary underline">
                            My Courses <x-icon name="arrow-right" class="h-3.5 w-3.5" /></a>
                    </div>
                    <div class="mt-4 space-y-3">
                        @forelse ($enrolments as $enrolment)
                            <div class="card flex flex-wrap items-center gap-3 p-4 sm:p-5">
                                <span class="dash-icon-tile bg-primary/10 text-primary"><x-icon name="book-open" class="h-5 w-5" /></span>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('courses.show', $enrolment->course?->slug) }}" class="font-semibold text-heading hover:text-primary">{{ $enrolment->course?->title }}</a>
                                    <p class="caption text-muted">Requested {{ $enrolment->requested_at?->timezone('Asia/Kathmandu')->format('d M Y') ?? $enrolment->created_at->format('d M Y') }}
                                        @if ($enrolment->note) · {{ $enrolment->note }} @endif</p>
                                </div>
                                @if (isset($paidOrders[$enrolment->course_id]))
                                    <x-status-pill status="paid" />
                                    <a href="{{ route('orders.invoice', $paidOrders[$enrolment->course_id]) }}" class="caption flex items-center gap-1 font-semibold text-primary underline">
                                        <x-icon name="receipt" class="h-3.5 w-3.5" /> Invoice</a>
                                @endif
                                <x-status-pill :status="$enrolment->status" :label="$enrolment->status_label" />
                                @if ($enrolment->status === 'approved' && ! isset($paidOrders[$enrolment->course_id])
                                    && $enrolment->course?->effective_price !== null && (float) $enrolment->course->effective_price > 0)
                                    <a href="{{ route('checkout.show', $enrolment->course) }}" class="btn flex items-center gap-2 rounded-xl bg-primary px-4 py-2 text-white hover:bg-primary-dark">
                                        <x-icon name="wallet" class="h-4 w-4" /> Pay Now</a>
                                @endif
                                @if ($enrolment->status === 'pending')
                                    <form method="POST" action="{{ route('enrolments.cancel', $enrolment) }}"
                                          onsubmit="return confirm('Cancel this enrolment request?')">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="caption font-semibold text-red-700 underline">Cancel request</button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <x-empty-state icon="graduation-cap" title="No enrolments yet"
                                           desc="You have not requested enrolment yet. Browse Class 8–12 (SEE & +2), Bachelor & Master courses and start learning.">
                                <a href="{{ route('courses.index') }}" class="btn mt-5 inline-flex items-center gap-2 rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">
                                    <x-icon name="search" class="h-4 w-4" /> Browse Courses</a>
                            </x-empty-state>
                        @endforelse
                    </div>
                </section>

                <section>
                    <h2 class="dash-section-title">
                        <span class="dash-icon-tile bg-accent/15 text-accent"><x-icon name="target" class="h-5 w-5" /></span>
                        Recommended for {{ $user->program?->name ?? 'You' }}
                    </h2>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                        @forelse ($recommended as $course)
                            <x-course-card :course="$course" />
                        @empty
                            <p class="text-[15px] text-muted">No more courses to recommend right now. <a href="{{ route('courses.index') }}" class="font-semibold text-primary underline">View all courses</a></p>
                        @endforelse
                    </div>
                </section>
            </div>

            <aside class="space-y-5">
                @if (! empty($statusMix))
                    <section class="card p-5 sm:p-6">
                        <h2 class="dash-section-title">
                            <span class="dash-icon-tile bg-primary/10 text-primary"><x-icon name="target" class="h-5 w-5" /></span>
                            Enrolment Status
                        </h2>
                        <div class="mt-5">
                            <x-donut :segments="$statusMix" center-label="enrolments" :size="132" />
                        </div>
                    </section>
                @endif

                <section>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="dash-section-title">
                            <span class="dash-icon-tile bg-accent/15 text-accent"><x-icon name="radio" class="h-5 w-5" /></span>
                            Live Classes
                        </h2>
                        <a href="{{ route('live-classes.index') }}" class="caption flex items-center gap-1 font-semibold text-primary underline">
                            Full timetable <x-icon name="arrow-right" class="h-3.5 w-3.5" /></a>
                    </div>
                    <div class="mt-4 space-y-3">
                        @forelse ($liveClasses as $class)
                            <x-live-class-row :class="$class" />
                        @empty
                            <div class="card p-5 text-center">
                                <span class="dash-icon-tile mx-auto bg-surface text-muted"><x-icon name="calendar" class="h-5 w-5" /></span>
                                <p class="mt-3 text-[15px] text-muted">No live classes scheduled for your courses yet — schedule to be announced.</p>
                            </div>
                        @endforelse
                    </div>
                </section>

                <section class="card p-5 sm:p-6">
                    <h2 class="dash-section-title">
                        <span class="dash-icon-tile bg-success/10 text-success"><x-icon name="help" class="h-5 w-5" /></span>
                        Need Help?
                    </h2>
                    <p class="mt-3 text-[15px] text-muted">Priced courses can be paid online (eSewa/Khalti/manual receipt).
                        For courses with fees to be announced, the academy confirms payment on WhatsApp.</p>
                    <a href="{{ route('orders.index') }}" class="btn mt-4 flex items-center justify-center gap-2 rounded-xl border border-line px-5 py-3 text-heading hover:border-primary hover:text-primary">
                        <x-icon name="history" class="h-4 w-4" /> Payment History</a>
                    <a href="{{ \App\Support\Site::whatsappUrl('Namaste Aarem Online Educational Academy, I need guidance about courses for '.($user->study_label ?? 'my program').'.') }}"
                       target="_blank" rel="noopener" class="btn mt-3 flex items-center justify-center gap-2 rounded-xl bg-success px-5 py-3 text-white hover:brightness-95">
                        <x-icon name="message" class="h-4 w-4" /> Chat on WhatsApp</a>
                </section>
            </aside>
        </div>
    </div>
</section>
@endsection

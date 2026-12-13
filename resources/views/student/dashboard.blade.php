@extends('layouts.app')
@section('title', 'Student Dashboard — Aarem')
@section('content')
<section class="section !py-10">
    <div class="wrap">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="h-section">Namaste, {{ $user->name }}</h1>
                <p class="mt-2 flex flex-wrap items-center gap-2 text-[15px] text-muted">
                    @if ($user->study_label)<span class="chip bg-primary-light/60 text-primary-dark">{{ $user->study_label }}</span>@endif
                    @if ($user->hasVerifiedEmail())
                        <span class="chip bg-success/10 text-success">✓ Email verified</span>
                    @else
                        <a href="{{ route('verification.notice') }}" class="chip bg-accent/15 text-heading">Email not verified</a>
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ \App\Support\Site::whatsappUrl('Namaste Aarem Online Educational Academy, I am '.$user->name.' ('.($user->study_label ?? 'student').'). I need help with my enrolment.') }}"
                   target="_blank" rel="noopener" class="btn rounded-xl bg-success px-4 py-2.5 text-white hover:brightness-95">WhatsApp the Academy</a>
                <a href="{{ route('profile.edit') }}" class="btn rounded-xl border border-line bg-white px-4 py-2.5 text-heading hover:border-primary hover:text-primary">Edit Profile</a>
            </div>
        </div>

        {{-- In-app notices: enrolment decisions --}}
        @foreach ($notices as $notice)
            <div class="mt-5 rounded-2xl border px-5 py-4 {{ $notice->status === 'approved' ? 'border-success/30 bg-success/10' : 'border-accent/50 bg-accent/10' }}" role="status">
                <p class="text-[15px] font-semibold text-heading">
                    {{ $notice->status === 'approved' ? '🎉 Enrolment approved' : 'Enrolment update' }}:
                    {{ $notice->course?->title }}
                </p>
                <p class="caption mt-1 text-muted">
                    {{ $notice->reviewed_at?->timezone('Asia/Kathmandu')->format('d M Y') }}
                    @if ($notice->status === 'approved') · If a fee applies and you have not paid yet, use Pay Now below or ask on WhatsApp. @endif
                    @if ($notice->note) · Note: {{ $notice->note }} @endif
                </p>
            </div>
        @endforeach

        {{-- Batch 7 in-app reminders: classes within 24 hours --}}
        @foreach ($classReminders ?? [] as $reminder)
            <div class="mt-5 rounded-2xl border border-primary/30 bg-primary/5 px-5 py-4" role="status">
                <p class="text-[15px] font-semibold text-heading">
                    {{ $reminder->isLiveNow() ? '🔴 Live now' : '⏰ Live class reminder' }}: {{ $reminder->title }}
                </p>
                <p class="caption mt-1 text-muted">{{ $reminder->when_label }}
                    · <a href="{{ route('live-classes.index') }}" class="font-semibold text-primary underline">Open timetable to join</a></p>
            </div>
        @endforeach

        <div class="mt-8 grid gap-8 lg:grid-cols-3">
            <div class="space-y-8 lg:col-span-2">
                @if (! empty($continueLearning) && $continueLearning->isNotEmpty())
                    <section>
                        <h2 class="h-sub">Continue Learning</h2>
                        <div class="mt-4 space-y-3">
                            @foreach ($continueLearning as $row)
                                <div class="card p-4">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <div class="min-w-0 flex-1">
                                            <p class="font-semibold text-heading">{{ $row['enrolment']->course?->title }}</p>
                                            <p class="caption text-muted">{{ $row['progress']['completed'] }}/{{ $row['progress']['total'] }} lessons · {{ $row['progress']['percent'] }}% complete</p>
                                        </div>
                                        @if ($row['progress']['continue'])
                                            <a href="{{ route('learn.show', [$row['enrolment']->course, $row['progress']['continue']]) }}"
                                               class="btn rounded-xl bg-primary px-4 py-2.5 text-white hover:brightness-95">▶ {{ $row['progress']['continue']->title }}</a>
                                        @endif
                                    </div>
                                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-canvas">
                                        <div class="h-full bg-success" style="width: {{ $row['progress']['percent'] }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
                <section>
                    <div class="flex items-center justify-between">
                        <h2 class="h-sub">My Enrolments</h2>
                        <a href="{{ route('my-courses') }}" class="caption font-semibold text-primary underline">My Courses</a>
                    </div>
                    <div class="mt-4 space-y-3">
                        @forelse ($enrolments as $enrolment)
                            <div class="card flex flex-wrap items-center gap-3 p-4">
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('courses.show', $enrolment->course?->slug) }}" class="font-semibold text-heading hover:text-primary">{{ $enrolment->course?->title }}</a>
                                    <p class="caption text-muted">Requested {{ $enrolment->requested_at?->timezone('Asia/Kathmandu')->format('d M Y') ?? $enrolment->created_at->format('d M Y') }}
                                        @if ($enrolment->note) · {{ $enrolment->note }} @endif</p>
                                </div>
                                @if (isset($paidOrders[$enrolment->course_id]))
                                    <span class="chip bg-success/10 text-success">✓ Paid</span>
                                    <a href="{{ route('orders.invoice', $paidOrders[$enrolment->course_id]) }}" class="caption font-semibold text-primary underline">Invoice</a>
                                @endif
                                <span class="chip {{ $enrolment->status_badge_classes }}">{{ $enrolment->status_label }}</span>
                                @if ($enrolment->status === 'approved' && ! isset($paidOrders[$enrolment->course_id])
                                    && $enrolment->course?->effective_price !== null && (float) $enrolment->course->effective_price > 0)
                                    <a href="{{ route('checkout.show', $enrolment->course) }}" class="btn rounded-xl bg-primary px-4 py-2 text-white hover:bg-primary-dark">Pay Now</a>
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
                            <div class="card p-6 text-center">
                                <p class="text-[15px] text-muted">You have not requested enrolment yet.</p>
                                <a href="{{ route('courses.index') }}" class="btn mt-4 inline-block rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Browse Courses</a>
                            </div>
                        @endforelse
                    </div>
                </section>

                <section>
                    <h2 class="h-sub">Recommended for {{ $user->program?->name ?? 'You' }}</h2>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                        @forelse ($recommended as $course)
                            <x-course-card :course="$course" />
                        @empty
                            <p class="text-[15px] text-muted">No more courses to recommend right now. <a href="{{ route('courses.index') }}" class="font-semibold text-primary underline">View all courses</a></p>
                        @endforelse
                    </div>
                </section>
            </div>

            <aside>
                <section>
                    <div class="flex items-center justify-between">
                        <h2 class="h-sub">Live Classes</h2>
                        <a href="{{ route('live-classes.index') }}" class="caption font-semibold text-primary underline">Full timetable</a>
                    </div>
                    <div class="mt-4 space-y-3">
                        @forelse ($liveClasses as $class)
                            <x-live-class-row :class="$class" />
                        @empty
                            <div class="card p-5">
                                <p class="text-[15px] text-muted">No live classes scheduled for your courses yet — schedule to be announced.</p>
                            </div>
                        @endforelse
                    </div>
                </section>
                <section class="card mt-5 p-5">
                    <h2 class="h-card">Need Help?</h2>
                    <p class="mt-2 text-[15px] text-muted">Priced courses can be paid online (eSewa/Khalti/manual receipt).
                        For courses with fees to be announced, the academy confirms payment on WhatsApp.</p>
                    <a href="{{ route('orders.index') }}" class="btn mt-3 block rounded-xl border border-line px-5 py-3 text-center text-heading hover:border-primary hover:text-primary">Payment History</a>
                    <a href="{{ \App\Support\Site::whatsappUrl('Namaste Aarem Online Educational Academy, I need guidance about courses for '.($user->study_label ?? 'my program').'.') }}"
                       target="_blank" rel="noopener" class="btn mt-4 block rounded-xl bg-success px-5 py-3 text-center text-white hover:brightness-95">Chat on WhatsApp</a>
                </section>
            </aside>
        </div>
    </div>
</section>
@endsection

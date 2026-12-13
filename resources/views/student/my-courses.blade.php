@extends('layouts.app')
@section('title', 'My Courses — Aarem')
@section('content')
<section class="section !py-10">
    <div class="wrap">
        <h1 class="h-section">My Courses</h1>
        <p class="lead mt-2 text-muted">Your approved enrolments — recorded lessons, progress and live class schedules.</p>
        <div class="mt-8 grid gap-6 md:grid-cols-2">
            @forelse ($enrolments as $enrolment)
                @php $course = $enrolment->course; @endphp
                <article class="card overflow-hidden">
                    <img src="{{ \App\Support\Media::url($course?->thumbnail, 'images/hero-teacher.svg') }}" alt="{{ $course?->title }} thumbnail"
                         width="640" height="360" loading="lazy" class="aspect-[16/9] w-full object-cover">
                    <div class="p-5">
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="h-card"><a href="{{ route('courses.show', $course?->slug) }}" class="hover:text-primary">{{ $course?->title }}</a></h2>
                            <span class="flex shrink-0 flex-col items-end gap-1">
                                <span class="chip {{ $enrolment->status_badge_classes }}">{{ $enrolment->status_label }}</span>
                                @if (isset($paidOrders[$course?->id]))
                                    <span class="chip bg-success/10 text-success">✓ Paid</span>
                                @endif
                            </span>
                        </div>
                        <p class="caption mt-2 text-muted">
                            {{ $course?->teachers->pluck('name')->join(', ') ?: 'Teacher to be announced' }}
                            · {{ $course?->type_label }} · {{ $course?->price_label }}
                        </p>
                        @php $prog = $progressByCourse[$course?->id] ?? null; @endphp
                        @if ($prog && $prog['total'] > 0)
                            <div class="mt-4">
                                <p class="caption font-semibold uppercase tracking-wide text-muted">
                                    Recorded lessons · {{ $prog['completed'] }}/{{ $prog['total'] }} completed
                                    @if ($prog['total_minutes']) · {{ intdiv($prog['total_minutes'], 60) }}h {{ $prog['total_minutes'] % 60 }}m total @endif
                                    · {{ $prog['percent'] }}%
                                </p>
                                <div class="mt-2 h-2 overflow-hidden rounded-full bg-canvas" role="progressbar" aria-valuenow="{{ $prog['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="h-full bg-success" style="width: {{ $prog['percent'] }}%"></div>
                                </div>
                                @if ($prog['continue'])
                                    <a href="{{ route('learn.show', [$course, $prog['continue']]) }}"
                                       class="btn mt-3 inline-block rounded-xl bg-primary px-4 py-2.5 text-white hover:brightness-95">
                                        {{ $prog['completed'] > 0 ? '▶ Continue: '.$prog['continue']->title : '▶ Start lessons' }}
                                    </a>
                                @endif
                            </div>
                        @else
                            <p class="caption mt-4 text-muted">Recorded lessons for this course will appear here soon.</p>
                        @endif
                        <h3 class="caption mt-4 font-semibold uppercase tracking-wide text-muted">Next Live Classes</h3>
                        <div class="mt-2 space-y-3">
                        @forelse ($liveClasses->get($course?->id, collect()) as $class)
                            <x-live-class-row :class="$class" :show-course="false" />
                        @empty
                            <p class="text-[15px] text-muted">Schedule to be announced.</p>
                        @endforelse
                        </div>
                        @if (isset($paidOrders[$course?->id]))
                                    <span class="chip bg-success/10 text-success">✓ Paid</span>
                                @endif
                            </span>
                        </div>
                        <p class="caption mt-2 text-muted">
                            {{ $course?->teachers->pluck('name')->join(', ') ?: 'Teacher to be announced' }}
                            · {{ $course?->type_label }} · {{ $course?->price_label }}
                        </p>
                        @php $prog = $progressByCourse[$course?->id] ?? null; @endphp
                        @if ($prog && $prog['total'] > 0)
                            <div class="mt-4">
                                <p class="caption font-semibold uppercase tracking-wide text-muted">
                                    Recorded lessons · {{ $prog['completed'] }}/{{ $prog['total'] }} completed
                                    @if ($prog['total_minutes']) · {{ intdiv($prog['total_minutes'], 60) }}h {{ $prog['total_minutes'] % 60 }}m total @endif
                                    · {{ $prog['percent'] }}%
                                </p>
                                <div class="mt-2 h-2 overflow-hidden rounded-full bg-canvas" role="progressbar" aria-valuenow="{{ $prog['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="h-full bg-success" style="width: {{ $prog['percent'] }}%"></div>
                                </div>
                                @if ($prog['continue'])
                                    <a href="{{ route('learn.show', [$course, $prog['continue']]) }}"
                                       class="btn mt-3 inline-block rounded-xl bg-primary px-4 py-2.5 text-white hover:brightness-95">
                                        {{ $prog['completed'] > 0 ? '▶ Continue: '.$prog['continue']->title : '▶ Start lessons' }}
                                    </a>
                                @endif
                            </div>
                        @else
                            <p class="caption mt-4 text-muted">Recorded lessons for this course will appear here soon.</p>
                        @endif
                        <h3 class="caption mt-4 font-semibold uppercase tracking-wide text-muted">Live Classes</h3>
                        @forelse ($liveClasses->get($course?->id, collect()) as $class)
                            <p class="mt-1.5 flex flex-wrap items-center gap-2 text-[15px] text-heading">
                                {{ $class->title }}
                                <span class="chip {{ $class->starts_at ? 'bg-primary/10 text-primary' : 'bg-accent/15 text-heading' }}">{{ $class->schedule_label }}</span>
                            </p>
                        @empty
                            <p class="mt-1.5 text-[15px] text-muted">Schedule to be announced.</p>
                        @endforelse
                        @if (isset($paidOrders[$course?->id]))
                            <a href="{{ route('orders.invoice', $paidOrders[$course->id]) }}"
                               class="btn mt-4 inline-block rounded-xl border border-line px-4 py-2.5 text-heading hover:border-primary hover:text-primary">Invoice</a>
                        @elseif ($course?->effective_price !== null && (float) $course->effective_price > 0)
                            <a href="{{ route('checkout.show', $course) }}"
                               class="btn mt-4 inline-block rounded-xl bg-primary px-4 py-2.5 text-white hover:bg-primary-dark">Pay Now</a>
                        @endif
                        <a href="{{ \App\Support\Site::whatsappUrl('Namaste Aarem Online Educational Academy, I am enrolled in '.$course?->title.'. Please share the class details.') }}"
                           target="_blank" rel="noopener" class="btn mt-4 inline-block rounded-xl border border-line px-4 py-2.5 text-heading hover:border-primary hover:text-primary">Ask on WhatsApp</a>
                    </div>
                </article>
            @empty
                <div class="card p-8 text-center md:col-span-2">
                    <p class="text-[15px] text-muted">No approved courses yet. Request enrolment and the academy will confirm on WhatsApp.</p>
                    <a href="{{ route('courses.index') }}" class="btn mt-4 inline-block rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Browse Courses</a>
                </div>
            @endforelse
        </div>
    </div>
</section>
@endsection

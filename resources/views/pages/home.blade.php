@extends('layouts.app')
@section('title', 'Aarem Online Educational Academy — BBA, BBM, BIM, MBA, MBS Online Tuition in Nepal')
@section('content')

{{-- ============ HERO ============ --}}
<section class="overflow-hidden border-b border-line bg-white">
    <div class="wrap grid items-center gap-12 py-12 lg:grid-cols-2 lg:py-16">
        <div>
            <span class="chip bg-primary-light/60 text-primary-dark">Welcome to Aarem Online Educational Academy</span>
            <h1 class="h-hero mt-5">Quality Online Tuition for <span class="text-primary">Bachelor &amp; Master</span> Students</h1>
            <p class="h-sub mt-3 text-heading">Learn Smart. <span class="text-accent">Achieve More.</span></p>
            <p class="lead mt-4 text-muted">
                BBA, BBM, BIM, BBS, MBA and MBS online tuition with lecturer Ram Khadka — live classes
                till board exam, recorded lectures, study material and old question solutions.
            </p>
            <div class="mt-7 flex flex-wrap gap-3">
                <x-buttons :href="route('courses.index')">Explore Courses</x-buttons>
                <a href="{{ \App\Support\Site::whatsappUrl('Hello Aarem, I want to know about Bachelor/Master online tuition.') }}"
                   target="_blank" rel="noopener"
                   class="btn inline-flex items-center justify-center gap-2 rounded-xl bg-success px-5 py-3 text-white transition hover:brightness-95">
                    <span aria-hidden="true">💬</span> WhatsApp Us
                </a>
            </div>
            <p class="caption mt-7 font-semibold uppercase tracking-wide text-muted">Choose your program</p>
            <ul class="mt-2.5 flex flex-wrap gap-2" aria-label="Programs">
                @forelse ($programs as $program)
                    <li><a href="{{ route('programs.show', $program->slug) }}"
                           class="btn inline-flex items-center rounded-full border border-line bg-white px-4 py-2 text-heading transition hover:border-primary hover:bg-primary hover:text-white">{{ $program->name }}</a></li>
                @empty
                    @foreach (['bba' => 'BBA', 'bbm' => 'BBM', 'bim' => 'BIM', 'bbs' => 'BBS', 'mba' => 'MBA', 'mbs' => 'MBS'] as $slug => $label)
                        <li><a href="{{ route('programs.show', $slug) }}"
                               class="btn inline-flex items-center rounded-full border border-line bg-white px-4 py-2 text-heading transition hover:border-primary hover:bg-primary hover:text-white">{{ $label }}</a></li>
                    @endforeach
                @endforelse
            </ul>
            <ul class="mt-8 grid gap-3 text-[15px] font-medium text-heading sm:grid-cols-3">
                <li class="flex items-center gap-2"><span class="text-success" aria-hidden="true">✓</span> Expert Teaching</li>
                <li class="flex items-center gap-2"><span class="text-success" aria-hidden="true">✓</span> Flexible Learning</li>
                <li class="flex items-center gap-2"><span class="text-success" aria-hidden="true">✓</span> Live &amp; Recorded Classes</li>
            </ul>
            <p class="caption mt-5 text-muted" lang="ne">स्नातक र स्नातकोत्तर तहका विद्यार्थीका लागि गुणस्तरीय अनलाइन शिक्षा।</p>
        </div>
        <x-hero-slider :courses="$courses" :teacher="$teacher" />
    </div>
    {{-- Trust statistics (real published counts, accurately labelled) --}}
    <div class="border-t border-line bg-canvas">
        <div class="wrap grid grid-cols-2 gap-6 py-8 text-center lg:grid-cols-4">
            @foreach (['stats_facebook_followers' => 'Facebook Followers', 'stats_programs' => 'Programs Supported', 'stats_universities' => 'Universities Covered', 'stats_top_lecture_views' => 'Views on Top Lecture'] as $key => $stat)
                <div>
                    <p class="font-heading text-[32px] font-bold leading-tight text-heading">{{ filled($settings[$key] ?? null) ? $settings[$key] : '—' }}</p>
                    <p class="caption font-semibold uppercase tracking-wide text-muted">{{ $stat }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ============ ACADEMIC LEVELS ============ --}}
<section class="section" id="levels">
    <div class="wrap">
        <x-section-heading eyebrow="Degree Levels" title="Bachelor & Master Online Tuition"
            desc="Structured online tuition for Bachelor and Master level students of Tribhuvan, Purbanchal and Pokhara Universities." />
        @if ($levels->isNotEmpty())
            <div class="mx-auto mt-10 grid max-w-4xl gap-5 sm:grid-cols-2">
                @foreach ($levels as $level)<x-level-card :level="$level" />@endforeach
            </div>
        @else
            <div class="mt-10"><x-empty-state title="Degree levels coming soon" desc="Bachelor and Master course information will be published here shortly. Send an enquiry for guidance." /></div>
        @endif
    </div>
</section>

{{-- ============ PROGRAMS ============ --}}
<section class="section border-y border-line bg-white" id="programs">
    <div class="wrap">
        <x-section-heading eyebrow="Programs" title="Choose Your Program"
            desc="Online tuition for BBA, BBM, BIM and BBS at Bachelor level, and MBA and MBS at Master level." />
        @if ($programs->isNotEmpty())
            <div class="mt-10 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($programs as $program)<x-program-card :program="$program" />@endforeach
            </div>
        @else
            <div class="mt-10"><x-empty-state title="Programs coming soon" desc="Program information will be published here shortly." /></div>
        @endif
    </div>
</section>

{{-- ============ SUBJECTS ============ --}}
<section class="section" id="subjects" x-data="{ level: 'all' }">
    <div class="wrap">
        <x-section-heading eyebrow="Subjects" title="Explore Subjects"
            desc="University subjects taught at Aarem. Filter by Bachelor or Master level." />
        <div class="mt-8 flex flex-wrap justify-center gap-2" role="tablist" aria-label="Filter subjects by level">
            <button type="button" @click="level = 'all'"
                    :class="level === 'all' ? 'bg-primary text-white' : 'bg-white text-heading border border-line'"
                    class="btn rounded-full px-4 py-2">All Subjects</button>
            @foreach ($levels as $lvl)
                <button type="button" @click="level = '{{ $lvl->slug }}'"
                        :class="level === '{{ $lvl->slug }}' ? 'bg-primary text-white' : 'bg-white text-heading border border-line'"
                        class="btn rounded-full px-4 py-2">{{ $lvl->name }}</button>
            @endforeach
        </div>
        @if ($subjects->isNotEmpty())
            <div class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                @foreach ($subjects as $subject)
                    <div x-show="level === 'all' || {{ json_encode($subject->level_slugs) }}.includes(level)">
                        <x-subject-card :subject="$subject" />
                    </div>
                @endforeach
            </div>
        @else
            <div class="mt-8"><x-empty-state title="Subjects coming soon" desc="Subject listings will be published here shortly." /></div>
        @endif
    </div>
</section>

{{-- ============ FEATURED COURSES ============ --}}
<section class="section border-y border-line bg-white" id="courses"
         x-data="{ level: 'all', q: '' }">
    <div class="wrap">
        <x-section-heading eyebrow="Courses" title="Explore Our Popular Courses"
            desc="Real online tuition courses for BBA, BBM, BIM, BBS, MBA and MBS students. Fees and schedules are confirmed on WhatsApp." />
        <div class="mx-auto mt-8 max-w-xl">
            <label class="sr-only" for="course-search">Search courses</label>
            <input id="course-search" type="search" x-model="q" class="input !rounded-full !px-5 !py-3 shadow-sm"
                   placeholder="Search courses or subjects…">
        </div>
        <div class="mt-5 flex flex-wrap justify-center gap-2" role="tablist" aria-label="Filter courses by level">
            <button type="button" @click="level = 'all'"
                    :class="level === 'all' ? 'bg-navy text-white' : 'bg-white text-heading border border-line'"
                    class="btn rounded-full px-4 py-2">All Courses</button>
            @foreach ($levels as $lvl)
                <button type="button" @click="level = '{{ $lvl->slug }}'"
                        :class="level === '{{ $lvl->slug }}' ? 'bg-navy text-white' : 'bg-white text-heading border border-line'"
                        class="btn rounded-full px-4 py-2">{{ $lvl->name }}</button>
            @endforeach
        </div>
        @if ($courses->isNotEmpty())
            <div class="mt-9 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($courses as $course)
                    <div x-show="(level === 'all' || {{ json_encode($course->level_slugs ?? []) }}.includes(level)) && ({{ json_encode(strtolower($course->title.' '.($course->subject?->name ?? '').' '.($course->program_label ?? ''))) }}.includes(q.toLowerCase()))">
                        <x-course-card :course="$course" />
                    </div>
                @endforeach
            </div>
        @else
            <div class="mt-9">
                <x-empty-state title="Featured courses coming soon" desc="New courses are being prepared. Send an enquiry and we will guide you to the right class.">
                    <button type="button" class="btn mt-5 rounded-xl bg-primary px-5 py-3 text-white"
                            @click="$dispatch('open-enquiry', { title: 'Course Enquiry', type: 'course' })">Send Enquiry</button>
                </x-empty-state>
            </div>
        @endif
        <div class="mt-10 text-center">
            <x-buttons :href="route('courses.index')" variant="outline">View All Courses</x-buttons>
        </div>
    </div>
</section>

{{-- ============ FEATURED & UPCOMING CLASSES ============ --}}
<section class="section bg-navy" id="featured-upcoming" x-data="{ tab: 'featured' }">
    <div class="wrap">
        <x-section-heading dark eyebrow="Live Learning" title="Featured & Upcoming Classes"
            desc="Join featured classes and see what is coming next. Schedules will be published here." />
        <div class="mt-8 flex justify-center" role="tablist" aria-label="Featured and upcoming classes">
            <div class="inline-flex rounded-full bg-white/10 p-1">
                <button type="button" role="tab" :aria-selected="tab === 'featured'" @click="tab = 'featured'"
                        :class="tab === 'featured' ? 'bg-white text-heading' : 'text-white'"
                        class="btn rounded-full px-5 py-2.5">Featured Classes</button>
                <button type="button" role="tab" :aria-selected="tab === 'upcoming'" @click="tab = 'upcoming'"
                        :class="tab === 'upcoming' ? 'bg-white text-heading' : 'text-white'"
                        class="btn rounded-full px-5 py-2.5">Upcoming Classes</button>
            </div>
        </div>

        <div x-show="tab === 'featured'" class="mt-9">
            @if ($featuredClasses->isNotEmpty())
                <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($featuredClasses as $fc)
                        <article class="card flex h-full flex-col overflow-hidden">
                            <img src="{{ \App\Support\Media::url($fc->course?->thumbnail, 'images/live-class.svg') }}" alt="{{ $fc->title }} featured class"
                                 width="640" height="360" loading="lazy" class="aspect-[16/9] w-full object-cover">
                            <div class="flex flex-1 flex-col p-5">
                                <p class="flex flex-wrap gap-1.5">
                                    @if ($fc->program)<span class="chip bg-primary-light/60 text-primary-dark">{{ $fc->program->name }}{{ $fc->semester ? ' · '.$fc->semester->name : '' }}</span>@endif
                                    @if ($fc->subject)<span class="chip bg-accent/15 text-heading">{{ $fc->subject->name }}</span>@endif
                                    <span class="chip bg-canvas text-muted">Live</span>
                                </p>
                                <h3 class="h-card mt-3">{{ $fc->title }}</h3>
                                <p class="caption mt-1.5 text-muted">{{ $fc->topic ?: 'Topic to be announced' }} · {{ $fc->teacher?->name ?? 'Teacher to be announced' }}</p>
                                <p class="caption mt-1 font-semibold text-primary">{{ $fc->schedule_label }}</p>
                                <button type="button" class="btn mt-auto rounded-lg bg-primary px-4 py-2.5 text-white hover:bg-primary-dark"
                                        style="margin-top:1rem"
                                        @click="$dispatch('open-enquiry', { title: @js('Enquire: '.$fc->title), type: 'course', courseId: {{ $fc->course_id ?? 'null' }}, subject: @js('Featured class: '.$fc->title) })">View Details / Enquire</button>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <x-empty-state title="Featured classes coming soon" desc="Featured live classes will be published here. Send an enquiry to be notified." />
            @endif
        </div>

        <div x-show="tab === 'upcoming'" x-cloak class="mx-auto mt-9 grid max-w-4xl gap-4">
            @forelse ($upcomingClasses as $uc)
                <article class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
                    <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-2xl bg-primary/10 text-primary">
                        <span class="caption font-bold uppercase">{{ $uc->program?->name ?? 'Live' }}</span>
                        <span class="font-heading text-[20px] font-bold leading-none">{{ $uc->semester?->semester_number ?? '–' }}</span>
                        <span class="caption font-semibold">{{ $uc->semester ? 'Semester' : '' }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="h-card">{{ $uc->title }}</h3>
                        <p class="caption mt-1 text-muted">{{ $uc->topic ?: 'Topic to be announced' }} · {{ $uc->teacher?->name ?? 'Teacher to be announced' }}</p>
                        <p class="caption mt-1 font-semibold text-primary">{{ $uc->schedule_label }}</p>
                    </div>
                    <button type="button" class="btn shrink-0 rounded-lg border border-line bg-white px-4 py-2.5 text-heading hover:border-primary hover:text-primary"
                            @click="$dispatch('open-enquiry', { title: @js('Notify Me: '.$uc->title), type: 'notify', liveClassId: {{ $uc->id }}, subject: @js('Notify me: '.$uc->title) })">Notify Me / Enquire</button>
                </article>
            @empty
                <x-empty-state title="No upcoming classes scheduled yet" desc="New live class schedules will be published here. Send an enquiry and we will notify you." />
            @endforelse
            <p class="caption text-center text-white/70">Joining links are shared with enrolled students only.</p>
        </div>
    </div>
</section>

{{-- ============ WHY ARRAMEDU ============ --}}
<section class="section" id="why">
    <div class="wrap">
        <x-section-heading eyebrow="Why Aarem" title="Why Learn With Aarem Online Educational Academy?" />
        <x-why-grid />
    </div>
</section>

{{-- ============ TEACHER INTRODUCTION ============ --}}
<section class="section border-y border-line bg-white" id="teachers">
    <div class="wrap grid items-center gap-12 lg:grid-cols-2">
        <div class="relative mx-auto w-full max-w-[520px]">
            <img src="{{ \App\Support\Media::url($teacher?->photo, 'images/teacher-placeholder.svg') }}" alt="Teacher photograph"
                 width="760" height="620" loading="lazy" class="w-full rounded-3xl border border-line shadow-xl">
            <div class="card absolute -bottom-5 left-5 px-4 py-3">
                <p class="text-[14px] font-semibold text-heading">Photo coming soon</p>
                <p class="caption text-muted">Real profile coming soon</p>
            </div>
        </div>
        <div>
            <p class="caption font-bold uppercase tracking-[0.14em] text-primary">Our Teachers</p>
            <h2 class="h-section mt-2">Learn From Teachers Who Care About Your Success</h2>
            <p class="lead mt-4 text-muted">
                At Aarem Online Educational Academy, we believe every student deserves quality education, clear explanations
                and the right guidance to achieve their academic goals.
            </p>
            @if ($teacher)
                <dl class="mt-6 space-y-3 text-[15px]">
                    <div class="flex gap-3"><dt class="w-36 shrink-0 font-semibold text-heading">Teacher</dt><dd class="text-muted">{{ $teacher->name }}</dd></div>
                    <div class="flex gap-3"><dt class="w-36 shrink-0 font-semibold text-heading">Qualification</dt><dd class="text-muted">{{ $teacher->qualification ?: 'To be announced' }}</dd></div>
                    <div class="flex gap-3"><dt class="w-36 shrink-0 font-semibold text-heading">Experience</dt><dd class="text-muted">{{ $teacher->experience ?: 'To be announced' }}</dd></div>
                    <div class="flex gap-3"><dt class="w-36 shrink-0 font-semibold text-heading">Subjects</dt><dd class="text-muted">{{ collect([$teacher->subjects_text, $teacher->levels_text])->filter()->join(' · ') ?: 'To be announced' }}</dd></div>
                </dl>
            @else
                <p class="mt-6 text-muted">Teacher profiles will be published here soon.</p>
            @endif
            <div class="mt-7"><x-buttons :href="route('teachers.index')">Meet Our Teachers</x-buttons></div>
        </div>
    </div>
</section>

{{-- ============ LIVE CLASSES ============ --}}
<section class="section" id="live-classes">
    <div class="wrap grid items-center gap-12 lg:grid-cols-2">
        <div>
            <p class="caption font-bold uppercase tracking-[0.14em] text-primary">Live Online Classes</p>
            <h2 class="h-section mt-2">Experience Learning Through Live Classes</h2>
            <p class="lead mt-4 text-muted">
                Interact with teachers, ask questions and learn together through scheduled online sessions.
            </p>
            <div class="mt-7 grid gap-4 sm:grid-cols-2">
                @forelse ($upcomingClasses->take(2) as $uc)
                    <div class="card p-5">
                        <p class="flex flex-wrap gap-1.5">
                            @if ($uc->program)<span class="chip bg-primary-light/60 text-primary-dark">{{ $uc->program->name }}{{ $uc->semester ? ' · '.$uc->semester->name : '' }}</span>@endif
                            @if ($uc->subject)<span class="chip bg-canvas text-muted">{{ $uc->subject->name }}</span>@endif
                        </p>
                        <h3 class="h-card mt-3">{{ $uc->title }}</h3>
                        <p class="caption mt-1.5 font-semibold text-primary">{{ $uc->schedule_label }}</p>
                    </div>
                @empty
                    <div class="card p-5 sm:col-span-2">
                        <p class="text-[15px] text-muted">Live class schedules will be published here soon.</p>
                    </div>
                @endforelse
            </div>
            <div class="mt-7 flex flex-wrap gap-3">
                <x-buttons href="#featured-upcoming">Explore Live Classes</x-buttons>
                <button type="button" class="btn rounded-xl border border-line bg-white px-5 py-3 text-heading hover:border-primary hover:text-primary"
                        @click="$dispatch('open-enquiry', { title: 'Live Class Enquiry', type: 'notify', subject: 'Live class enquiry' })">Ask About Live Classes</button>
            </div>
        </div>
        <img src="{{ asset('images/live-class.svg') }}" alt="Live online classroom illustration placeholder"
             width="880" height="640" loading="lazy" class="w-full rounded-3xl border border-line shadow-xl">
    </div>
</section>

{{-- ============ FREE STUDY MATERIALS ============ --}}
<section class="section border-y border-line bg-white" id="materials">
    <div class="wrap">
        <x-section-heading eyebrow="Study Materials" title="Study Resources to Help You Learn Smart"
            desc="Access helpful learning resources and improve your understanding beyond the classroom." />
        @if ($materials->isNotEmpty())
            <div class="mt-10 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($materials as $material)<x-material-card :material="$material" />@endforeach
            </div>
        @else
            <div class="mt-10"><x-empty-state title="Study materials coming soon" desc="Study material, old question solutions and recorded lectures will be published here." /></div>
        @endif
        <div class="mt-10 text-center"><x-buttons :href="route('materials')">Explore Study Materials</x-buttons></div>
    </div>
</section>

{{-- ============ HOW IT WORKS ============ --}}
<section class="section" id="how">
    <div class="wrap">
        <x-section-heading eyebrow="Getting Started" title="Start Learning in Four Simple Steps" />
        <ol class="relative mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['01', 'Explore Programs', 'Browse BBA, BBM, BIM, BBS, MBA and MBS courses by program, semester and subject.'],
                ['02', 'Select Your Program & Semester', 'Choose the course that matches your program, semester and goals.'],
                ['03', 'Complete Enrolment', 'Send an enquiry and complete enrolment with our guidance.'],
                ['04', 'Start Learning', 'Join live classes, watch recordings and use study materials.'],
            ] as [$num, $title, $desc])
                <li class="relative text-center lg:text-left">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-primary font-heading text-[18px] font-bold text-white lg:mx-0">{{ $num }}</span>
                    <h3 class="h-card mt-4">{{ $title }}</h3>
                    <p class="mx-auto mt-2 text-[15px] text-muted lg:mx-0">{{ $desc }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- ============ TESTIMONIALS ============ --}}
<section class="section border-y border-line bg-white" id="testimonials">
    <div class="wrap">
        <x-section-heading eyebrow="Testimonials" title="What Our Students Say"
            desc="Approved student feedback will be published here." />
        @if ($testimonials->isNotEmpty())
            <div class="mt-10 grid gap-5 md:grid-cols-3">
                @foreach ($testimonials as $item)<x-testimonial-card :item="$item" />@endforeach
            </div>
        @else
            <div class="mt-10"><x-empty-state title="Student feedback coming soon" desc="Approved student feedback will be published here." /></div>
        @endif
    </div>
</section>

{{-- ============ ARTICLES ============ --}}
<section class="section" id="articles">
    <div class="wrap">
        <x-section-heading eyebrow="Blog" title="Learn Beyond Your Classroom" />
        @if ($articles->isNotEmpty())
            <div class="mt-10 grid gap-5 md:grid-cols-3">
                @foreach ($articles as $article)<x-article-card :article="$article" />@endforeach
            </div>
        @else
            <div class="mt-10"><x-empty-state title="Articles coming soon" desc="Study guides and preparation tips will be published here." /></div>
        @endif
        <div class="mt-10 text-center">
            <x-buttons :href="route('blog.index')" variant="outline">View All Articles</x-buttons>
        </div>
    </div>
</section>

{{-- ============ CTA ============ --}}
<section class="bg-navy">
    <div class="wrap py-16 text-center sm:py-20">
        <h2 class="h-section !text-white">Your Academic Success Starts Here</h2>
        <p class="lead mx-auto mt-4 text-white/80">
            Join Aarem Online Educational Academy and take the next step towards smarter learning and better results.
        </p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <x-buttons :href="route('courses.index')" variant="accent">Explore Courses</x-buttons>
            <a href="{{ route('contact') }}" class="btn inline-flex items-center justify-center rounded-xl border border-white/40 px-5 py-3 text-white hover:bg-white/10">Contact Us</a>
        </div>
    </div>
</section>

{{-- ============ FAQ ============ --}}
<section class="section" id="faq">
    <div class="wrap">
        <x-section-heading eyebrow="FAQ" title="Frequently Asked Questions" />
        @if ($faqs->isNotEmpty())
            <div class="mx-auto mt-10 grid max-w-3xl gap-3">
                @foreach ($faqs as $i => $faq)
                    <x-faq-item :item="$faq" :open="$i === 0" />
                @endforeach
            </div>
        @else
            <div class="mt-10"><x-empty-state title="FAQs coming soon" desc="Common questions and answers will be published here." /></div>
        @endif
    </div>
</section>

@endsection

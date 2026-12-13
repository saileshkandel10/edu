@props(['programs' => collect(), 'teacher' => null, 'settings' => []])
{{-- Part 2: PW-style trusted-platform section below the banner slider --}}
<section class="overflow-hidden border-b border-line" style="background:linear-gradient(180deg,#F3F1FF 0%,var(--surface) 55%,#FFFFFF 100%)">
    <div class="wrap grid items-center gap-10 py-8 sm:py-12 lg:grid-cols-2 lg:py-16">
        <div>
            <span class="chip bg-primary-light/70 text-primary-dark">Welcome to Aarem Online Educational Academy</span>
            <h1 class="h-hero mt-5">Nepal's Trusted &amp; Affordable Online Academy for <span class="text-primary">Class 8 to Master</span> Students</h1>
            <p class="h-sub mt-3 text-heading">Learn Smart. <span class="text-accent">Achieve More.</span></p>
            <p class="lead mt-4 text-muted">
                Class 8, 9, 10 (SEE), 11 &amp; 12 (+2) plus BBA, BBM, BIM, BBS, MBA and MBS online
                tuition — live classes till board exam, recorded lectures, study material and old
                question solutions.
            </p>
            <p class="caption mt-7 font-semibold uppercase tracking-wide text-muted">Choose your program</p>
            <ul class="mt-2.5 flex flex-wrap gap-2" aria-label="Programs">
                @forelse ($programs as $program)
                    <li><a href="{{ route('programs.show', $program->slug) }}"
                           class="btn inline-flex items-center rounded-full border border-line bg-white px-4 py-2 text-heading transition hover:border-primary hover:bg-primary hover:text-white">{{ $program->name }}</a></li>
                @empty
                    @foreach (['class-8' => 'Class 8', 'class-9' => 'Class 9', 'class-10' => 'Class 10 (SEE)', 'class-11' => 'Class 11 (+2)', 'class-12' => 'Class 12 (+2)', 'bba' => 'BBA', 'bbm' => 'BBM', 'bim' => 'BIM', 'bbs' => 'BBS', 'mba' => 'MBA', 'mbs' => 'MBS'] as $slug => $label)
                        <li><a href="{{ route('programs.show', $slug) }}"
                               class="btn inline-flex items-center rounded-full border border-line bg-white px-4 py-2 text-heading transition hover:border-primary hover:bg-primary hover:text-white">{{ $label }}</a></li>
                    @endforeach
                @endforelse
            </ul>
            <div class="mt-7 flex flex-col gap-3 min-[480px]:flex-row min-[480px]:flex-wrap [&>*]:justify-center max-[479px]:[&>*]:w-full">
                <x-buttons :href="route('courses.index')">Explore Courses</x-buttons>
                <a href="{{ \App\Support\Site::whatsappUrl('Hello Aarem, I want to know about online tuition.') }}"
                   target="_blank" rel="noopener"
                   class="btn inline-flex items-center justify-center gap-2 rounded-xl bg-success px-5 py-3 text-white transition hover:brightness-95">
                    <span aria-hidden="true">💬</span> WhatsApp Us
                </a>
            </div>
            <ul class="mt-8 grid gap-3 text-[15px] font-medium text-heading sm:grid-cols-3">
                <li class="flex items-center gap-2"><span class="text-success" aria-hidden="true">✓</span> Expert Teaching</li>
                <li class="flex items-center gap-2"><span class="text-success" aria-hidden="true">✓</span> Flexible Learning</li>
                <li class="flex items-center gap-2"><span class="text-success" aria-hidden="true">✓</span> Live &amp; Recorded Classes</li>
            </ul>
            <p class="caption mt-5 text-muted" lang="ne">कक्षा ८ देखि स्नातकोत्तर तहसम्मका विद्यार्थीका लागि गुणस्तरीय अनलाइन शिक्षा।</p>
        </div>

        {{-- Right visual: dashed-circle decoration like PW, no fake photo --}}
        <div class="relative mx-auto w-full max-w-[520px]" aria-hidden="false">
            <div class="absolute -right-6 -top-6 h-56 w-56 rounded-full border-2 border-dashed border-primary/40" aria-hidden="true"></div>
            <div class="absolute -bottom-8 -left-6 h-44 w-44 rounded-full border-2 border-dashed border-accent/50" aria-hidden="true"></div>
            <span class="absolute right-10 top-2 h-3 w-3 rounded-full bg-secondary" aria-hidden="true"></span>
            <span class="absolute bottom-16 left-2 h-3 w-3 rounded-full bg-accent" aria-hidden="true"></span>
            <div class="relative overflow-hidden rounded-[2rem] border border-line bg-white shadow-xl">
                @if (filled($teacher?->photo))
                    <img src="{{ \App\Support\Media::url($teacher->photo) }}" alt="{{ $teacher->name }}, Finance & Account Lecturer at Aarem"
                         width="880" height="760" class="aspect-[880/760] w-full object-cover">
                @else
                    <img src="{{ asset('images/hero-teacher.svg') }}" alt="Online class illustration — teacher teaching students live online"
                         width="880" height="760" class="aspect-[880/760] w-full object-cover">
                @endif
                <div class="absolute left-4 top-4 max-w-[75%] rounded-2xl rounded-bl-sm bg-white px-4 py-2.5 text-[14px] font-semibold text-heading shadow-lg">
                    Ram Sir, when is the next live class? <span aria-hidden="true">💬</span>
                </div>
            </div>
            <div class="absolute -left-2 bottom-10 flex items-center gap-2.5 rounded-2xl bg-white px-4 py-3 shadow-xl sm:-left-6">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-accent/15 text-[18px]" aria-hidden="true">🔴</span>
                <span class="leading-tight">
                    <span class="block text-[14px] font-bold text-heading">Live + Recorded</span>
                    <span class="caption text-muted">Till board exam</span>
                </span>
            </div>
            <div class="absolute -right-2 top-16 flex items-center gap-2.5 rounded-2xl bg-white px-4 py-3 shadow-xl sm:-right-4">
                <img src="{{ asset('images/logo.svg') }}" alt="" width="36" height="36" class="h-9 w-9">
                <span class="leading-tight">
                    <span class="block text-[14px] font-bold text-heading">15K+ Views</span>
                    <span class="caption text-muted">Top lecture on YouTube</span>
                </span>
            </div>
        </div>
    </div>
    {{-- Trust statistics (real published counts, accurately labelled) --}}
    <div class="border-t border-line bg-white/70">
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

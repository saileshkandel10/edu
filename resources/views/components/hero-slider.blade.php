@props(['courses' => collect(), 'teacher' => null])
@php
    $featured = $courses->first();
    $slides = [
        [
            'eyebrow' => 'Admissions Open',
            'title' => 'Bachelor & Master Online Tuition — Admissions Open',
            'text' => 'BBA, BBM, BIM, BBS, MBA and MBS classes for Tribhuvan, Purbanchal and Pokhara University students.',
            'cta' => 'Explore Programs',
            'url' => route('courses.index'),
            'panel' => 'from-primary-dark via-primary to-secondary',
            'icon' => '🎓',
            'image' => null,
        ],
        [
            'eyebrow' => 'Featured Course',
            'title' => $featured?->title ?? 'Derivative Finance — BBA 8th Semester',
            'text' => $featured?->subtitle ?: 'Our most-watched lecture series, with 15K+ views on YouTube.',
            'cta' => 'View Course',
            'url' => $featured ? route('courses.show', $featured->slug) : route('courses.index'),
            'panel' => 'from-secondary via-primary to-primary-dark',
            'icon' => '📈',
            'image' => filled($featured?->thumbnail) ? \App\Support\Media::url($featured->thumbnail) : null,
        ],
        [
            'eyebrow' => 'Live + Recorded',
            'title' => 'Live Classes Till Board Exam, Recordings Anytime',
            'text' => 'Scheduled live sessions with recordings, study material and “Old is Gold” question solutions.',
            'cta' => 'See Live Classes',
            'url' => url('/#featured-upcoming'),
            'panel' => 'from-primary-dark via-primary to-accent',
            'icon' => '🔴',
            'image' => null,
        ],
        [
            'eyebrow' => 'Learn From the Author',
            'title' => ($teacher?->name ?? 'Ram Khadka').' — Finance & Account Lecturer',
            'text' => 'Author of “Fundamentals of Financial Derivatives & Risk Management” (2025). Your Success is My Mission.',
            'cta' => 'Meet Our Teacher',
            'url' => $teacher ? route('teachers.show', $teacher->slug) : route('teachers.index'),
            'panel' => 'from-primary-dark via-secondary to-primary',
            'icon' => '📚',
            'image' => filled($teacher?->photo) ? \App\Support\Media::url($teacher->photo) : null,
        ],
    ];
@endphp
<div class="relative mx-auto w-full max-w-[560px]" role="region" aria-roledescription="carousel" aria-label="Aarem highlights"
     x-data="{
        i: 0, n: {{ count($slides) }}, timer: null, touchX: null,
        reduced: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        start() { this.stop(); if (!this.reduced) this.timer = setInterval(() => this.next(), 5000); },
        stop() { if (this.timer) clearInterval(this.timer); this.timer = null; },
        next() { this.i = (this.i + 1) % this.n; },
        prev() { this.i = (this.i - 1 + this.n) % this.n; },
        go(k) { this.i = k; this.start(); },
        swipe(e) { if (this.touchX === null) return; const dx = e.changedTouches[0].clientX - this.touchX;
                   if (Math.abs(dx) > 40) { dx < 0 ? this.next() : this.prev(); this.start(); } this.touchX = null; }
     }"
     x-init="start()"
     @mouseenter="stop()" @mouseleave="start()" @focusin="stop()" @focusout="start()"
     @touchstart.passive="touchX = $event.touches[0].clientX; stop()" @touchend.passive="swipe($event)">
    <div class="relative h-[340px] overflow-hidden rounded-3xl shadow-xl sm:h-[380px]">
        @foreach ($slides as $k => $slide)
            <article class="hero-slide absolute inset-0 bg-gradient-to-br {{ $slide['panel'] }}"
                     x-show="i === {{ $k }}" x-cloak
                     :class="i === {{ $k }} ? 'opacity-100' : 'opacity-0 pointer-events-none'"
                     role="group" aria-roledescription="slide" aria-label="{{ $k + 1 }} of {{ count($slides) }}: {{ $slide['eyebrow'] }}"
                     :aria-hidden="i !== {{ $k }}">
                @if ($slide['image'])
                    <img src="{{ $slide['image'] }}" alt="" width="1120" height="760" loading="{{ $k === 0 ? 'eager' : 'lazy' }}"
                         class="absolute inset-0 h-full w-full object-cover opacity-30">
                @endif
                <div class="absolute -right-10 -top-10 h-44 w-44 rounded-full bg-white/10" aria-hidden="true"></div>
                <div class="absolute -bottom-14 -left-8 h-40 w-40 rounded-full bg-accent/25" aria-hidden="true"></div>
                <span class="absolute right-6 top-6 text-[44px] leading-none" aria-hidden="true">{{ $slide['icon'] }}</span>
                <div class="relative flex h-full flex-col justify-end p-6 sm:p-8">
                    <span class="chip w-fit bg-accent text-heading">{{ $slide['eyebrow'] }}</span>
                    <h2 class="mt-3 max-w-[24ch] !text-white">{{ $slide['title'] }}</h2>
                    <p class="mt-2 max-w-[46ch] text-[15px] font-medium text-white/85">{{ $slide['text'] }}</p>
                    <a href="{{ $slide['url'] }}" class="btn mt-5 inline-flex w-fit items-center gap-2 rounded-xl bg-white px-5 py-3 text-heading transition hover:bg-canvas"
                       :tabindex="i === {{ $k }} ? 0 : -1">{{ $slide['cta'] }} <span aria-hidden="true">→</span></a>
                </div>
            </article>
        @endforeach
        <button type="button" @click="prev(); start()" aria-label="Previous slide"
                class="absolute left-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-heading shadow transition hover:bg-white">‹</button>
        <button type="button" @click="next(); start()" aria-label="Next slide"
                class="absolute right-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-heading shadow transition hover:bg-white">›</button>
    </div>
    <div class="mt-4 flex items-center justify-center gap-2" role="tablist" aria-label="Choose slide">
        @foreach ($slides as $k => $slide)
            <button type="button" role="tab" @click="go({{ $k }})" aria-label="Slide {{ $k + 1 }}: {{ $slide['eyebrow'] }}"
                    :aria-selected="i === {{ $k }}"
                    :class="i === {{ $k }} ? 'w-7 bg-primary' : 'w-2.5 bg-line hover:bg-muted'"
                    class="h-2.5 rounded-full transition-all"></button>
        @endforeach
    </div>
</div>

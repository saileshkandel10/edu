@props(['courses' => collect(), 'teacher' => null])
@php
    $featured = $courses->first();
    /* PW-style wide banner slides — real Aarem data only. */
    $slides = [
        [
            'pill' => 'Admissions Open!',
            'headline' => 'BACHELOR & MASTER BATCHES',
            'outline' => 'FOR BBA, BBM, BIM, BBS, MBA & MBS STUDENTS',
            'cta' => 'Tap to Explore!',
            'url' => route('courses.index'),
            'panel' => 'from-primary-dark via-primary to-secondary',
            'icon' => '🎓',
        ],
        [
            'pill' => 'Featured Course',
            'headline' => mb_strtoupper($featured?->title ?? 'Derivative Finance — BBA 8th'),
            'outline' => 'OUR MOST-WATCHED LECTURE SERIES · 15K+ VIEWS',
            'cta' => 'View Course!',
            'url' => $featured ? route('courses.show', $featured->slug) : route('courses.index'),
            'panel' => 'from-secondary via-primary to-primary-dark',
            'icon' => '📈',
        ],
        [
            'pill' => 'Live + Recorded',
            'headline' => 'LIVE CLASSES TILL BOARD EXAM',
            'outline' => 'RECORDINGS, STUDY MATERIAL & OLD IS GOLD SOLUTIONS',
            'cta' => 'View Live Classes!',
            'url' => url('/#featured-upcoming'),
            'panel' => 'from-primary-dark via-primary to-accent',
            'icon' => '🔴',
        ],
        [
            'pill' => 'Learn From the Author',
            'headline' => mb_strtoupper(($teacher?->name ?? 'Ram Khadka').' Sir'),
            'outline' => 'FINANCE & ACCOUNT LECTURER · AUTHOR (2025)',
            'cta' => 'Meet Our Teacher!',
            'url' => $teacher ? route('teachers.show', $teacher->slug) : route('teachers.index'),
            'panel' => 'from-primary-dark via-secondary to-primary',
            'icon' => '📚',
        ],
    ];
@endphp
{{-- Part 1: full-width banner slider (PW-style), directly under header --}}
<div class="relative w-full overflow-hidden bg-white pt-3 sm:pt-4" role="region" aria-roledescription="carousel" aria-label="Aarem highlights"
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
    <div class="relative px-[3%] lg:px-[10%]">
        <div class="hero-track flex gap-3 transition-transform duration-700 ease-out sm:gap-4"
             :style="`transform: translateX(calc(${-i * 100}% - ${i} * 1rem))`">
            @foreach ($slides as $k => $slide)
                <article class="relative h-[290px] flex-[0_0_100%] overflow-hidden rounded-2xl bg-gradient-to-r {{ $slide['panel'] }} shadow-lg sm:h-[330px] lg:h-[360px]"
                         role="group" aria-roledescription="slide" aria-label="{{ $k + 1 }} of {{ count($slides) }}: {{ $slide['pill'] }}"
                         :aria-hidden="i !== {{ $k }}">
                    {{-- Decorative shapes + A logo watermark --}}
                    <div class="absolute -left-16 top-1/2 h-64 w-64 -translate-y-1/2 rounded-full border-[26px] border-white/10" aria-hidden="true"></div>
                    <div class="absolute -right-10 -top-16 h-56 w-56 rounded-full bg-white/10" aria-hidden="true"></div>
                    <div class="absolute bottom-6 right-[16%] hidden h-24 w-24 rounded-full border-2 border-dashed border-white/30 lg:block" aria-hidden="true"></div>
                    <img src="{{ asset('images/logo-white.svg') }}" alt="" aria-hidden="true" width="416" height="424"
                         class="pointer-events-none absolute -right-4 bottom-0 h-[88%] w-auto opacity-15 sm:right-8">
                    <span class="absolute right-5 top-5 hidden text-[52px] leading-none drop-shadow sm:block lg:right-14" aria-hidden="true">{{ $slide['icon'] }}</span>
                    <div class="relative flex h-full flex-col items-center justify-center px-5 text-center sm:px-10">
                        <span class="rounded-lg bg-white px-4 py-1.5 text-[15px] font-bold text-heading shadow sm:text-[17px]">{{ $slide['pill'] }}</span>
                        <h2 class="mt-4 max-w-[22ch] text-[clamp(26px,4.6vw,46px)] font-bold uppercase leading-[1.12] tracking-tight !text-white">
                            <span class="text-accent" style="text-shadow:0 2px 14px rgb(0 0 0/.25)">{{ $slide['headline'] }}</span>
                        </h2>
                        <p class="mt-4 max-w-full rounded-xl border-2 border-white/80 px-4 py-2 text-[12px] font-bold uppercase tracking-wide text-white sm:text-[16px]">{{ $slide['outline'] }}</p>
                        <a href="{{ $slide['url'] }}" :tabindex="i === {{ $k }} ? 0 : -1"
                           class="btn mt-6 inline-flex items-center gap-2 rounded-xl bg-white px-6 py-3 uppercase tracking-wide text-heading shadow transition hover:bg-primary-light">{{ $slide['cta'] }}</a>
                    </div>
                </article>
            @endforeach
        </div>
        <button type="button" @click="prev(); start()" aria-label="Previous slide"
                class="absolute left-[4%] top-1/2 z-10 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-black/25 text-[26px] leading-none text-white backdrop-blur transition hover:bg-black/45 lg:left-[11%]">‹</button>
        <button type="button" @click="next(); start()" aria-label="Next slide"
                class="absolute right-[4%] top-1/2 z-10 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-black/25 text-[26px] leading-none text-white backdrop-blur transition hover:bg-black/45 lg:right-[11%]">›</button>
    </div>
    <div class="flex items-center justify-center gap-2 py-4" role="tablist" aria-label="Choose slide">
        @foreach ($slides as $k => $slide)
            <button type="button" role="tab" @click="go({{ $k }})" aria-label="Slide {{ $k + 1 }}: {{ $slide['pill'] }}"
                    :aria-selected="i === {{ $k }}"
                    :class="i === {{ $k }} ? 'bg-heading' : 'bg-line hover:bg-muted'"
                    class="h-2 w-2 rounded-full transition-all"></button>
        @endforeach
    </div>
</div>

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
{{-- Part 1: full-width banner slider (PW-style), directly under header.
     Native scroll-snap carousel: the browser owns scrolling (touch, wheel,
     drag), JS only scrolls to measured slide offsets so every slide lands
     perfectly centred at any viewport width. --}}
<div class="relative w-full overflow-hidden bg-white pt-3 sm:pt-4" role="region" aria-roledescription="carousel" aria-label="Aarem highlights"
     x-data="{
        i: 0, n: {{ count($slides) }}, timer: null, resumeTimer: null, raf: null,
        dragging: false, dragMoved: false, dragStartX: 0, dragStartScroll: 0,
        reduced: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        track() { return this.$refs.track; },
        slides() { return [...this.track().querySelectorAll('[data-slide]')]; },
        /* Exact scrollLeft that centres slide k, from live DOM measurements. */
        targetFor(k) {
            const t = this.track(), s = this.slides()[k];
            if (!s) return 0;
            const max = t.scrollWidth - t.clientWidth;
            const left = s.offsetLeft - (t.clientWidth - s.offsetWidth) / 2;
            return Math.max(0, Math.min(left, max));
        },
        go(k, instant = false) {
            this.i = ((k % this.n) + this.n) % this.n;
            this.track().scrollTo({ left: this.targetFor(this.i), behavior: (instant || this.reduced) ? 'auto' : 'smooth' });
        },
        next() { this.go(this.i + 1); },
        prev() { this.go(this.i - 1); },
        start() { this.stop(); if (!this.reduced) this.timer = setInterval(() => this.next(), 5000); },
        stop() { if (this.timer) clearInterval(this.timer); this.timer = null; },
        pauseThenResume() {
            this.stop();
            if (this.resumeTimer) clearTimeout(this.resumeTimer);
            this.resumeTimer = setTimeout(() => this.start(), 6000);
        },
        /* Keep dots/arrows in sync with wherever scrolling actually lands. */
        onScroll() {
            if (this.raf) return;
            this.raf = requestAnimationFrame(() => {
                this.raf = null;
                const t = this.track(), centre = t.scrollLeft + t.clientWidth / 2;
                let best = 0, bestDist = Infinity;
                this.slides().forEach((s, k) => {
                    const d = Math.abs((s.offsetLeft + s.offsetWidth / 2) - centre);
                    if (d < bestDist) { bestDist = d; best = k; }
                });
                this.i = best;
            });
        },
        onPointerDown(e) {
            if (e.pointerType !== 'mouse' || e.button !== 0) return;
            this.dragging = true; this.dragMoved = false;
            this.dragStartX = e.clientX; this.dragStartScroll = this.track().scrollLeft;
            this.track().setPointerCapture(e.pointerId);
        },
        onPointerMove(e) {
            if (!this.dragging) return;
            const dx = e.clientX - this.dragStartX;
            if (Math.abs(dx) > 4) this.dragMoved = true;
            if (this.dragMoved) this.track().scrollLeft = this.dragStartScroll - dx;
        },
        onPointerUp(e) {
            if (!this.dragging) return;
            this.dragging = false;
            /* Snap to the nearest slide so a drag always lands centred. */
            this.go(this.i);
            this.pauseThenResume();
            setTimeout(() => { this.dragMoved = false; }, 0);
        },
        init() {
            this.$nextTick(() => { this.go(0, true); this.start(); });
            let resizeTimer = null;
            window.addEventListener('resize', () => {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(() => this.go(this.i, true), 120);
            });
        }
     }"
     @mouseenter="stop()" @mouseleave="start()" @focusin="stop()" @focusout="start()">
    <div class="relative [container-type:inline-size]">
        <div x-ref="track" tabindex="0" aria-label="Banner slides, use left and right arrow keys"
             @scroll.passive="onScroll()"
             @pointerdown="onPointerDown($event)" @pointermove="onPointerMove($event)"
             @pointerup="onPointerUp($event)" @pointercancel="onPointerUp($event)"
             @click.capture="if (dragMoved) { $event.preventDefault(); $event.stopPropagation(); }"
             @touchstart.passive="pauseThenResume()"
             @keydown.left.prevent="prev(); pauseThenResume()"
             @keydown.right.prevent="next(); pauseThenResume()"
             class="hero-scroll relative flex snap-x snap-mandatory gap-4 overflow-x-auto px-[6cqw] pb-1 pt-1 outline-none lg:px-[10cqw]">
            @foreach ($slides as $k => $slide)
                <article data-slide class="relative h-[290px] flex-[0_0_88cqw] snap-center overflow-hidden rounded-2xl bg-gradient-to-r {{ $slide['panel'] }} shadow-lg sm:h-[330px] lg:h-[360px] lg:flex-[0_0_80cqw]"
                         role="group" aria-roledescription="slide" aria-label="{{ $k + 1 }} of {{ count($slides) }}: {{ $slide['pill'] }}">
                    {{-- Decorative shapes + A logo watermark --}}
                    <div class="absolute -left-16 top-1/2 h-64 w-64 -translate-y-1/2 rounded-full border-[26px] border-white/10" aria-hidden="true"></div>
                    <div class="absolute -right-10 -top-16 h-56 w-56 rounded-full bg-white/10" aria-hidden="true"></div>
                    <div class="absolute bottom-6 right-[16%] hidden h-24 w-24 rounded-full border-2 border-dashed border-white/30 lg:block" aria-hidden="true"></div>
                    <img src="{{ asset('images/logo-white.svg') }}" alt="" aria-hidden="true" width="416" height="424" draggable="false"
                         class="pointer-events-none absolute -right-4 bottom-0 h-[88%] w-auto select-none opacity-15 sm:right-8">
                    <span class="absolute right-5 top-5 hidden select-none text-[52px] leading-none drop-shadow sm:block lg:right-14" aria-hidden="true">{{ $slide['icon'] }}</span>
                    <div class="relative flex h-full flex-col items-center justify-center px-5 text-center sm:px-10">
                        <span class="rounded-lg bg-white px-4 py-1.5 text-[15px] font-bold text-heading shadow sm:text-[17px]">{{ $slide['pill'] }}</span>
                        <h2 class="mt-4 max-w-[22ch] text-[clamp(26px,4.6vw,46px)] font-bold uppercase leading-[1.12] tracking-tight !text-white">
                            <span class="text-accent" style="text-shadow:0 2px 14px rgb(0 0 0/.25)">{{ $slide['headline'] }}</span>
                        </h2>
                        <p class="mt-4 max-w-full rounded-xl border-2 border-white/80 px-4 py-2 text-[12px] font-bold uppercase tracking-wide text-white sm:text-[16px]">{{ $slide['outline'] }}</p>
                        <a href="{{ $slide['url'] }}" draggable="false"
                           class="btn mt-6 inline-flex items-center gap-2 rounded-xl bg-white px-6 py-3 uppercase tracking-wide text-heading shadow transition hover:bg-primary-light">{{ $slide['cta'] }}</a>
                    </div>
                </article>
            @endforeach
        </div>
        <button type="button" @click="prev(); pauseThenResume()" aria-label="Previous slide"
                class="absolute left-[7%] top-1/2 z-10 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-black/25 text-[26px] leading-none text-white backdrop-blur transition hover:bg-black/45 lg:left-[11%]">‹</button>
        <button type="button" @click="next(); pauseThenResume()" aria-label="Next slide"
                class="absolute right-[7%] top-1/2 z-10 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-black/25 text-[26px] leading-none text-white backdrop-blur transition hover:bg-black/45 lg:right-[11%]">›</button>
    </div>
    <div class="flex items-center justify-center gap-2 py-4" role="tablist" aria-label="Choose slide">
        @foreach ($slides as $k => $slide)
            <button type="button" role="tab" @click="go({{ $k }}); pauseThenResume()" aria-label="Slide {{ $k + 1 }}: {{ $slide['pill'] }}"
                    :aria-selected="i === {{ $k }}"
                    :class="i === {{ $k }} ? 'w-6 bg-heading' : 'w-2 bg-line hover:bg-muted'"
                    class="h-2 rounded-full transition-all"></button>
        @endforeach
    </div>
</div>

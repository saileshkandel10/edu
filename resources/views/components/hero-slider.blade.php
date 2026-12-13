@props(['courses' => collect(), 'teacher' => null])
@php
    $featured = $courses->first();
    /* PW-style wide banner slides — real Aarem data only. */
    $slides = [
        [
            'pill' => 'Admissions Open!',
            'headline' => 'CLASS 8 TO MASTER BATCHES',
            'outline' => 'CLASS 8–12 (+2) · BBA · BBM · BIM · BBS · MBA · MBS',
            'cta' => 'Tap to Explore!',
            'url' => route('courses.index'),
            'panel' => 'from-primary-dark via-primary to-secondary',
            'icon' => 'graduation-cap',
        ],
        [
            'pill' => 'SEE & +2',
            'headline' => 'CLASS 8, 9, 10, 11 & 12 TUITION',
            'outline' => 'LIVE + RECORDED · STUDY MATERIAL · OLD IS GOLD',
            'cta' => 'View SEE & +2!',
            'url' => route('programs.show', 'class-10'),
            'panel' => 'from-accent via-primary to-primary-dark',
            'icon' => 'target',
        ],
        [
            'pill' => 'Featured Course',
            'headline' => mb_strtoupper($featured?->title ?? 'Derivative Finance — BBA 8th'),
            'outline' => 'OUR MOST-WATCHED LECTURE SERIES · 15K+ VIEWS',
            'cta' => 'View Course!',
            'url' => $featured ? route('courses.show', $featured->slug) : route('courses.index'),
            'panel' => 'from-secondary via-primary to-primary-dark',
            'icon' => 'trending-up',
        ],
        [
            'pill' => 'Live + Recorded',
            'headline' => 'LIVE CLASSES TILL BOARD EXAM',
            'outline' => 'RECORDINGS, STUDY MATERIAL & OLD IS GOLD SOLUTIONS',
            'cta' => 'View Live Classes!',
            'url' => url('/#featured-upcoming'),
            'panel' => 'from-primary-dark via-primary to-accent',
            'icon' => 'radio',
        ],
        [
            'pill' => 'Learn From the Author',
            'headline' => mb_strtoupper(($teacher?->name ?? 'Ram Khadka').' Sir'),
            'outline' => 'FINANCE & ACCOUNT LECTURER · AUTHOR (2025)',
            'cta' => 'Meet Our Teacher!',
            'url' => $teacher ? route('teachers.show', $teacher->slug) : route('teachers.index'),
            'panel' => 'from-primary-dark via-secondary to-primary',
            'icon' => 'book-open',
        ],
    ];
    /* Infinite loop track: [clone of last, real slides, clone of first]
       so every resting slide — including the first — is centred with a
       previous-slide peek on the left and next-slide peek on the right,
       exactly like PW. JS jumps clone -> real slide invisibly on settle. */
    $n = count($slides);
    $track = array_merge(
        [['slide' => $slides[$n - 1], 'k' => $n - 1, 'clone' => true]],
        array_map(fn ($k) => ['slide' => $slides[$k], 'k' => $k, 'clone' => false], range(0, $n - 1)),
        [['slide' => $slides[0], 'k' => 0, 'clone' => true]],
    );
@endphp
{{-- Part 1: full-width banner slider (PW-style), directly under header.
     Native scroll-snap carousel with cloned end slides for a seamless
     infinite loop; JS scrolls to measured offsets (see heroSlider in
     resources/js/app.js) so slides land perfectly centred. --}}
<div class="relative w-full overflow-hidden bg-white pt-3 sm:pt-4" role="region" aria-roledescription="carousel" aria-label="Aarem highlights"
     x-data="heroSlider({{ $n }})"
     @mouseenter="stop()" @mouseleave="start()" @focusin="stop()" @focusout="start()">
    <div class="relative [container-type:inline-size]">
        <div x-ref="track" tabindex="0" aria-label="Banner slides, use left and right arrow keys"
             @scroll.passive="onScroll()"
             @pointerdown="onPointerDown($event)" @pointermove="onPointerMove($event)"
             @pointerup="onPointerUp()" @pointercancel="onPointerUp()"
             @click.capture="if (dragMoved) { $event.preventDefault(); $event.stopPropagation(); }"
             @touchstart.passive="pauseThenResume()"
             @keydown.left.prevent="prev(); pauseThenResume()"
             @keydown.right.prevent="next(); pauseThenResume()"
             class="hero-scroll relative flex snap-x snap-mandatory gap-3 overflow-x-auto px-[5cqw] pb-1 pt-1 outline-none lg:gap-4 lg:px-[6.5cqw]">
            @foreach ($track as $entry)
                @php $slide = $entry['slide']; @endphp
                <article data-slide data-real="{{ $entry['k'] }}"
                         @if ($entry['clone']) aria-hidden="true" @endif
                         class="relative h-[270px] flex-[0_0_90cqw] snap-center overflow-hidden rounded-2xl bg-gradient-to-r {{ $slide['panel'] }} shadow-lg sm:h-[300px] lg:h-[320px] lg:flex-[0_0_87cqw]"
                         role="group" aria-roledescription="slide" aria-label="{{ $entry['k'] + 1 }} of {{ $n }}: {{ $slide['pill'] }}">
                    {{-- Decorative shapes + A logo watermark --}}
                    <div class="absolute -left-16 top-1/2 h-64 w-64 -translate-y-1/2 rounded-full border-[26px] border-white/10" aria-hidden="true"></div>
                    <div class="absolute -right-10 -top-16 h-56 w-56 rounded-full bg-white/10" aria-hidden="true"></div>
                    <div class="absolute bottom-6 right-[16%] hidden h-24 w-24 rounded-full border-2 border-dashed border-white/30 lg:block" aria-hidden="true"></div>
                    <img src="{{ asset('images/logo-white.svg') }}" alt="" aria-hidden="true" width="416" height="424" draggable="false"
                         class="pointer-events-none absolute -right-4 bottom-0 h-[88%] w-auto select-none opacity-15 sm:right-8">
                    <span class="absolute right-5 top-5 hidden h-14 w-14 items-center justify-center rounded-2xl border border-white/25 bg-white/15 text-white shadow-lg backdrop-blur sm:flex lg:right-10" aria-hidden="true">
                        <x-icon :name="$slide['icon']" class="h-7 w-7" />
                    </span>
                    <div class="relative flex h-full flex-col items-center justify-center px-4 text-center min-[400px]:px-6 sm:px-10">
                        <span class="rounded-lg bg-white px-4 py-1.5 text-[15px] font-bold text-heading shadow sm:text-[17px]">{{ $slide['pill'] }}</span>
                        <h2 class="mt-4 max-w-[24ch] text-[clamp(25px,3.8vw,42px)] font-bold uppercase leading-[1.12] tracking-tight !text-white">
                            <span class="text-accent" style="text-shadow:0 2px 14px rgb(0 0 0/.25)">{{ $slide['headline'] }}</span>
                        </h2>
                        <p class="mt-4 max-w-full rounded-xl border-2 border-white/80 px-4 py-2 text-[12px] font-bold uppercase tracking-wide text-white sm:text-[16px]">{{ $slide['outline'] }}</p>
                        <a href="{{ $slide['url'] }}" draggable="false" @if ($entry['clone']) tabindex="-1" @endif
                           class="btn mt-6 inline-flex items-center gap-2 rounded-xl bg-white px-6 py-3 uppercase tracking-wide text-heading shadow transition hover:bg-primary-light">{{ $slide['cta'] }}</a>
                    </div>
                </article>
            @endforeach
        </div>
        {{-- Pre-position on the first real slide (centred, left peek
             visible) before first paint, so there is no flash of the
             cloned last slide or white gap on load. --}}
        <script>
            (function () {
                var t = document.currentScript.previousElementSibling;
                var s = t && t.querySelectorAll('[data-slide]')[1];
                if (s) t.scrollLeft = s.offsetLeft - (t.clientWidth - s.offsetWidth) / 2;
            })();
        </script>
        <button type="button" @click="prev(); pauseThenResume()" aria-label="Previous slide"
                class="absolute left-2 top-1/2 z-10 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-black/30 text-white backdrop-blur transition hover:bg-black/50 sm:left-4">
            <x-icon name="chevron-right" class="h-6 w-6 rotate-180" />
        </button>
        <button type="button" @click="next(); pauseThenResume()" aria-label="Next slide"
                class="absolute right-2 top-1/2 z-10 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-black/30 text-white backdrop-blur transition hover:bg-black/50 sm:right-4">
            <x-icon name="chevron-right" class="h-6 w-6" />
        </button>
    </div>
    <div class="flex items-center justify-center gap-1 py-1" role="tablist" aria-label="Choose slide">
        @foreach ($slides as $k => $slide)
            <button type="button" role="tab" @click="go({{ $k }}); pauseThenResume()" aria-label="Slide {{ $k + 1 }}: {{ $slide['pill'] }}"
                    :aria-selected="i === {{ $k }}"
                    class="flex h-11 items-center justify-center px-1"><span :class="i === {{ $k }} ? 'w-6 bg-heading' : 'w-2 bg-line'"
                    class="block h-2 rounded-full transition-all"></span></button>
        @endforeach
    </div>
</div>

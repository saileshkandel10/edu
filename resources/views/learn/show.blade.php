@extends('layouts.app')
@section('title', $lesson->title.' — '.$course->title.' — Aarem')
@section('content')
<section class="section !py-10">
    <div class="wrap">
        <p class="caption text-muted">
            <a href="{{ route('courses.show', $course->slug) }}" class="font-semibold text-primary underline">{{ $course->title }}</a>
            · {{ $chapter->title }}
            @if ($lesson->is_free_preview)<span class="chip ml-1 bg-success/10 text-success">Free preview</span>@endif
        </p>
        <div class="mt-4 grid gap-8 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <h1 class="h-section">{{ $lesson->title }}</h1>
                <p class="caption mt-2 text-muted">
                    @if ($lesson->duration_minutes){{ $lesson->duration_minutes }} min · @endif
                    Course progress: {{ $courseProgress['completed'] }}/{{ $courseProgress['total'] }} lessons ({{ $courseProgress['percent'] }}%)
                </p>

                <div class="mt-5 overflow-hidden rounded-2xl bg-navy shadow">
                    <div class="aspect-video w-full">
                        @if (! $embed)
                            <div class="flex h-full items-center justify-center p-8 text-center text-white/80">
                                <p>Video for this lesson is not available yet. Please check back soon or ask on WhatsApp.</p>
                            </div>
                        @elseif ($embed['provider'] === 'mp4')
                            <video id="lesson-video" class="h-full w-full" controls preload="metadata"
                                   @if ($progress?->last_position_seconds) data-resume="{{ $progress->last_position_seconds }}" @endif>
                                <source src="{{ $embed['mp4_url'] }}" type="video/mp4">
                            </video>
                        @else
                            <iframe id="lesson-frame" class="h-full w-full" src="{{ $embed['embed_url'] }}"
                                    title="{{ $lesson->title }}" loading="lazy"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                                    allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                        @endif
                    </div>
                </div>

                @if ($lesson->description)
                    <p class="mt-5 leading-relaxed text-ink/90">{{ $lesson->description }}</p>
                @endif

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    @auth
                        <form method="POST" action="{{ route('learn.complete', [$course, $lesson]) }}">
                            @csrf
                            <input type="hidden" name="completed" value="{{ $progress?->is_completed ? 0 : 1 }}">
                            <button class="btn rounded-xl {{ $progress?->is_completed ? 'border border-line bg-white text-heading' : 'bg-success text-white hover:brightness-95' }} px-4 py-2.5">
                                {{ $progress?->is_completed ? '✓ Completed — undo' : 'Mark as complete' }}
                            </button>
                        </form>
                    @else
                        <a href="{{ route('register') }}" class="btn rounded-xl bg-primary px-4 py-2.5 text-white hover:brightness-95">Create free account to track progress</a>
                    @endauth
                    @if ($lesson->notes_path)
                        <a href="{{ route('learn.notes', [$course, $lesson]) }}" class="btn rounded-xl border border-line bg-white px-4 py-2.5 text-heading hover:border-primary hover:text-primary">Download notes (PDF)</a>
                    @endif
                    <span class="ml-auto flex gap-2">
                        @if ($prev)<a href="{{ route('learn.show', [$course, $prev]) }}" class="btn rounded-xl border border-line bg-white px-4 py-2.5 text-heading hover:border-primary hover:text-primary">← Previous</a>@endif
                        @if ($next)<a href="{{ route('learn.show', [$course, $next]) }}" class="btn rounded-xl bg-primary px-4 py-2.5 text-white hover:brightness-95">Next lesson →</a>@endif
                    </span>
                </div>
            </div>

            <aside class="card h-fit p-5">
                <h2 class="h-card">Course lessons</h2>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-canvas" role="progressbar" aria-valuenow="{{ $courseProgress['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full bg-success" style="width: {{ $courseProgress['percent'] }}%"></div>
                </div>
                @foreach ($chapters as $ch)
                    <h3 class="caption mt-5 font-semibold uppercase tracking-wide text-muted">{{ $ch->title }}</h3>
                    <ul class="mt-2 space-y-1.5">
                        @foreach ($ch->lessons as $l)
                            @php $open = $canWatchAll || $l->is_free_preview; @endphp
                            <li>
                                @if ($open)
                                    <a href="{{ route('learn.show', [$course, $l]) }}"
                                       class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-[15px] {{ $l->id === $lesson->id ? 'bg-primary/10 font-semibold text-primary' : 'text-heading hover:bg-canvas' }}">
                                        <span aria-hidden="true">{{ in_array($l->id, $completedIds, true) ? '✅' : '▶️' }}</span>
                                        <span class="flex-1">{{ $l->title }}</span>
                                        @if ($l->is_free_preview)<span class="chip bg-success/10 text-success">Preview</span>@endif
                                        @if ($l->duration_minutes)<span class="caption text-muted">{{ $l->duration_minutes }}m</span>@endif
                                    </a>
                                @else
                                    <span class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-[15px] text-muted">
                                        <span aria-hidden="true">🔒</span><span class="flex-1">{{ $l->title }}</span>
                                        @if ($l->duration_minutes)<span class="caption">{{ $l->duration_minutes }}m</span>@endif
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endforeach
                @unless ($canWatchAll)
                    <a href="{{ route('courses.show', $course->slug) }}" class="btn mt-5 block rounded-xl bg-accent px-4 py-2.5 text-center font-semibold text-heading hover:brightness-95">Enrol to unlock all lessons</a>
                @endunless
            </aside>
        </div>
    </div>
</section>

@auth
<script>
(function () {
    const csrf = @json(csrf_token());
    const completeUrl = @json(route('learn.complete', [$course, $lesson]));
    const positionUrl = @json(route('learn.position', [$course, $lesson]));
    const alreadyDone = @json((bool) $progress?->is_completed);
    function post(url, data) {
        fetch(url, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            body: JSON.stringify(data), keepalive: true}).catch(() => {});
    }
    const video = document.getElementById('lesson-video');
    if (video) {
        const resume = parseInt(video.dataset.resume || '0', 10);
        if (resume > 5) video.addEventListener('loadedmetadata', () => { video.currentTime = resume; }, {once: true});
        let last = 0;
        video.addEventListener('timeupdate', () => {
            const now = Math.floor(video.currentTime);
            if (now - last >= 10) { last = now; post(positionUrl, {position_seconds: now}); }
        });
        video.addEventListener('ended', () => { if (!alreadyDone) post(completeUrl, {completed: true}); });
    }
    // YouTube auto-complete via IFrame API (best effort; manual button always works).
    const frame = document.getElementById('lesson-frame');
    if (frame && frame.src.includes('youtube') && !alreadyDone) {
        const tag = document.createElement('script');
        tag.src = 'https://www.youtube.com/iframe_api';
        document.head.appendChild(tag);
        window.onYouTubeIframeAPIReady = function () {
            new YT.Player('lesson-frame', {events: {onStateChange: function (e) {
                if (e.data === YT.PlayerState.ENDED) post(completeUrl, {completed: true});
            }}});
        };
    }
})();
</script>
@endauth
@endsection

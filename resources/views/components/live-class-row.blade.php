@props(['class', 'showCourse' => true])
{{-- Batch 7 live-class row. The meeting link is NEVER rendered here:
     Join posts to the checked redirect endpoint (access + window +
     attendance). Countdown is display-only; the server re-checks. --}}
<div class="card p-4">
    <div class="flex flex-wrap items-start gap-3">
        <div class="min-w-0 flex-1">
            <p class="font-semibold text-heading">{{ $class->title }}</p>
            <p class="caption text-muted">
                @if ($showCourse && $class->course){{ $class->course->title }} · @endif
                @if ($class->program){{ $class->program->name }}@if ($class->semester) · {{ $class->semester->name }}@endif · @endif
                {{ $class->teacher?->name ?? 'Teacher TBA' }}
                @if ($class->topic) · {{ $class->topic }}@endif
            </p>
            <p class="mt-1.5 flex flex-wrap items-center gap-2">
                <span class="chip {{ $class->state === 'live' ? 'bg-red-50 text-red-700' : ($class->starts_at && $class->status === 'scheduled' ? 'bg-primary/10 text-primary' : 'bg-accent/15 text-heading') }}">
                    {{ $class->state === 'cancelled' ? 'Cancelled' : $class->when_label }}
                </span>
                @if (in_array($class->state, ['live', 'joinable'], true))
                    <span class="chip bg-success/10 text-success">{{ $class->state_label }}</span>
                @elseif ($class->state === 'upcoming' && $class->starts_at->lte(now()->addDay()))
                    <span class="chip bg-accent/15 text-heading"
                          x-data="{ left: '', tick() { const s = Math.max(0, Math.floor((new Date('{{ $class->starts_at->toIso8601String() }}') - Date.now()) / 1000)); const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60); this.left = s === 0 ? 'Starting now' : 'Starts in ' + (h ? h + 'h ' : '') + m + 'm'; } }"
                          x-init="tick(); setInterval(() => tick(), 30000)" x-text="left">
                        Starts {{ $class->starts_at->timezone('Asia/Kathmandu')->diffForHumans() }}
                    </span>
                @endif
            </p>
            @if ($class->status === 'cancelled' && $class->cancel_reason)
                <p class="caption mt-1.5 text-red-700">Reason: {{ $class->cancel_reason }}</p>
            @endif
        </div>
        <div class="flex shrink-0 flex-col items-end gap-2">
            @if ($class->joinWindowOpen())
                <form method="POST" action="{{ route('live-classes.join', $class) }}" target="_blank">
                    @csrf
                    <button type="submit" class="btn flex items-center gap-2 rounded-xl bg-success px-4 py-2.5 text-white hover:brightness-95">
                        <x-icon name="radio" class="h-4 w-4" /> Join{{ $class->platform_label ? ' on '.$class->platform_label : ' Class' }}
                    </button>
                </form>
            @elseif ($class->state === 'upcoming')
                <span class="caption text-muted">Join opens 15 min before class</span>
            @endif
            @if ($class->recording_visible && $class->state !== 'live')
                <a href="{{ route('live-classes.recording', $class) }}"
                   class="btn flex items-center gap-2 rounded-xl border border-line px-4 py-2.5 text-heading hover:border-primary hover:text-primary"><x-icon name="play" class="h-4 w-4" /> Watch Recording</a>
            @endif
        </div>
    </div>
</div>

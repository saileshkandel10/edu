@props(['course'])
<article class="card card-hover flex h-full flex-col overflow-hidden" data-level="{{ $course->academicLevel?->slug }}">
    <a href="{{ route('courses.show', $course->slug) }}" class="relative block">
        <img src="{{ \App\Support\Media::url($course->thumbnail, 'images/hero-teacher.svg') }}" alt="{{ $course->title }} course thumbnail"
             width="640" height="360" loading="lazy" class="aspect-[16/9] w-full object-cover">
        @if ($course->program_label)
            <span class="chip absolute left-3 top-3 bg-navy/90 text-white">{{ $course->program_label }}{{ $course->semester ? ' · '.$course->semester->name : '' }}</span>
        @elseif ($course->subtitle)
            <span class="chip absolute left-3 top-3 bg-navy/90 text-white">{{ $course->subtitle }}</span>
        @endif
        <span class="chip absolute right-3 top-3 bg-accent text-heading">{{ $course->type_label }}</span>
    </a>
    <div class="flex flex-1 flex-col p-5">
        <p class="caption font-semibold uppercase tracking-wide text-primary">{{ $course->subject?->name ?? 'Course' }}</p>
        <h3 class="h-card mt-1.5">
            <a href="{{ route('courses.show', $course->slug) }}" class="hover:text-primary">{{ $course->title }}</a>
        </h3>
        <p class="caption mt-2 text-muted">{{ $course->teachers->pluck('name')->join(', ') ?: 'Teacher to be announced' }}</p>
        <p class="caption mt-1 text-muted">
            {{ $course->lessons_count ? $course->lessons_count.' lessons' : 'Lessons: to be announced' }}
            · {{ $course->duration_text ?: 'Duration: to be announced' }}
        </p>
        <div class="mt-auto flex items-center justify-between gap-3 pt-4">
            <span class="text-[15px] font-bold text-heading">
                @if ($course->discount_price && $course->price && (float) $course->discount_price < (float) $course->price)
                    {{ $course->price_label }}
                    <span class="caption font-medium text-muted line-through">NPR {{ number_format((float) $course->price) }}</span>
                @else
                    {{ $course->price_label }}
                @endif
            </span>
            <a href="{{ route('courses.show', $course->slug) }}"
               class="btn rounded-lg bg-primary px-3.5 py-2 text-white hover:bg-primary-dark">View Details</a>
        </div>
        <div class="mt-3">
            <x-enrol-button :course="$course" block />
        </div>
    </div>
</article>

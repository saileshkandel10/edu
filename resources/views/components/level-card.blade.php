@props(['level'])
<a href="{{ route('levels.show', $level->slug) }}" class="card card-hover group block h-full overflow-hidden">
    <img src="{{ \App\Support\Media::url($level->image, 'images/hero-teacher.svg') }}" alt="{{ $level->name }} illustration"
         width="640" height="400" loading="lazy" class="aspect-[8/5] w-full object-cover">
    <div class="p-5">
        <p class="caption font-bold uppercase tracking-wide text-primary">{{ $level->range_label }}</p>
        <h3 class="h-card mt-1 group-hover:text-primary">{{ $level->name }}</h3>
        <p class="mt-2 text-[15px] text-muted">{{ $level->description }}</p>
        <span class="btn mt-4 inline-flex items-center gap-1.5 text-primary">Explore Courses <span aria-hidden="true">→</span></span>
    </div>
</a>

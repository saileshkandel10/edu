@props(['program'])
<a href="{{ route('programs.show', $program->slug) }}" class="card card-hover group block h-full p-6">
    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 text-2xl" aria-hidden="true">{{ $program->icon ?: '🎓' }}</span>
    <p class="caption mt-4 font-bold uppercase tracking-wide text-accent">{{ $program->academicLevel?->name }}</p>
    <h3 class="h-card mt-1 group-hover:text-primary">{{ $program->name }}</h3>
    <p class="mt-2 text-[15px] text-muted">{{ $program->description }}</p>
    <span class="btn mt-4 inline-flex items-center gap-1.5 text-primary">Explore Courses <span aria-hidden="true">→</span></span>
</a>

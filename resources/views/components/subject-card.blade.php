@props(['subject'])
<a href="{{ route('courses.index', ['subject' => $subject->slug]) }}"
   class="card card-hover group flex items-center gap-3 p-4">
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 font-heading text-[17px] font-bold text-primary" aria-hidden="true">{{ $subject->icon ?: '✎' }}</span>
    <span class="min-w-0">
        <span class="block truncate text-[15px] font-semibold text-heading group-hover:text-primary">{{ $subject->name }}</span>
        <span class="caption block text-muted">Explore →</span>
    </span>
</a>

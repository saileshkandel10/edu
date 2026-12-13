@props(['teacher'])
<article class="card card-hover h-full overflow-hidden">
    <img src="{{ \App\Support\Media::url($teacher->photo, 'images/teacher-placeholder.svg') }}" alt="{{ $teacher->name }} photo"
         width="640" height="480" loading="lazy" class="aspect-[4/3] w-full object-cover">
    <div class="p-5">
        <h3 class="h-card">{{ $teacher->name }}</h3>
        <p class="caption mt-1 text-muted">{{ collect([$teacher->qualification, $teacher->experience])->filter()->join(' · ') ?: 'Profile details to be announced' }}</p>
        <p class="mt-3 flex flex-wrap gap-1.5">
            @foreach (array_filter(array_map('trim', explode(',', (string) $teacher->subjects_text))) as $subject)
                <span class="chip bg-primary-light/60 text-primary-dark">{{ $subject }}</span>
            @endforeach
            @if ($teacher->levels_text)
                <span class="chip bg-canvas text-muted">{{ $teacher->levels_text }}</span>
            @endif
        </p>
        <a href="{{ route('teachers.show', $teacher->slug) }}" class="btn mt-4 inline-flex text-primary">View Profile →</a>
    </div>
</article>

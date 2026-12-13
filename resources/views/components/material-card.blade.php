@props(['material'])
<article class="card card-hover flex h-full flex-col p-6">
    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-accent/15 text-2xl" aria-hidden="true">
        {{ match ($material->category) { 'model-questions' => '❓', 'previous-year' => '🕘', 'syllabus', 'worksheet' => '📄', default => '🗒' } }}
    </span>
    <h3 class="h-card mt-4">{{ $material->title }}</h3>
    <p class="caption mt-1 font-semibold uppercase tracking-wide text-primary">
        {{ $material->label ?: collect([$material->program?->name, $material->semester?->name, $material->subject?->name, $material->category_label])->filter()->join(' · ') }}
    </p>
    <p class="mt-2 text-[15px] text-muted">{{ $material->description }}</p>
    <div class="mt-auto pt-5">
        @if ($material->is_downloadable)
            <a href="{{ route('materials.download', $material->slug) }}"
               class="btn inline-flex rounded-lg bg-primary px-4 py-2.5 text-white hover:bg-primary-dark">Download Free</a>
        @else
            <button type="button" class="btn rounded-lg border border-line bg-white px-4 py-2.5 text-heading hover:border-primary hover:text-primary"
                    @click="$dispatch('open-enquiry', { title: @js('Study Materials: '.$material->title), type: 'general', subject: @js('Study materials: '.$material->title) })">Request Materials</button>
        @endif
    </div>
</article>

@props(['item'])
<figure class="card h-full p-6">
    @if (str_contains(strtolower($item->quote.' '.$item->name), 'demo') || str_contains(strtolower($item->quote), 'demonstration'))
        <span class="chip bg-accent/15 text-heading">Demonstration content</span>
    @endif
    <blockquote class="mt-4 text-[15px] leading-relaxed text-ink">“{{ $item->quote }}”</blockquote>
    <figcaption class="mt-5 flex items-center gap-3">
        @if ($item->photo)
            <img src="{{ \App\Support\Media::url($item->photo) }}" alt="" width="44" height="44" loading="lazy" class="h-11 w-11 rounded-full object-cover">
        @else
            <span class="flex h-11 w-11 items-center justify-center rounded-full bg-primary/10 font-heading font-bold text-primary" aria-hidden="true">{{ mb_substr($item->name, 0, 1) }}</span>
        @endif
        <span>
            <span class="block text-[15px] font-semibold text-heading">{{ $item->name }}</span>
            <span class="caption block text-muted">{{ $item->program_label }}</span>
        </span>
    </figcaption>
</figure>

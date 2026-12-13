@props(['article'])
<article class="card card-hover flex h-full flex-col overflow-hidden">
    <a href="{{ route('blog.show', $article->slug) }}">
        <img src="{{ \App\Support\Media::url($article->image, 'images/live-class.svg') }}" alt="{{ $article->title }} illustration"
             width="640" height="360" loading="lazy" class="aspect-[16/9] w-full object-cover">
    </a>
    <div class="flex flex-1 flex-col p-5">
        <p class="caption font-semibold uppercase tracking-wide text-primary">{{ $article->category }} · {{ $article->date_label }}</p>
        <h3 class="h-card mt-1.5"><a href="{{ route('blog.show', $article->slug) }}" class="hover:text-primary">{{ $article->title }}</a></h3>
        <p class="mt-2 text-[15px] text-muted">{{ $article->excerpt }}</p>
        <a href="{{ route('blog.show', $article->slug) }}" class="btn mt-auto inline-flex pt-4 text-primary">Read More →</a>
    </div>
</article>

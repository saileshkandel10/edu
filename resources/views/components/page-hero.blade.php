@props(['eyebrow' => null, 'title', 'desc' => null])
<section class="border-b border-line bg-white">
    <div class="wrap py-12 sm:py-16">
        @if ($eyebrow)<p class="caption font-bold uppercase tracking-[0.14em] text-primary">{{ $eyebrow }}</p>@endif
        <h1 class="h-section mt-2 max-w-3xl">{{ $title }}</h1>
        @if ($desc)<p class="lead mt-3 text-muted">{{ $desc }}</p>@endif
        {{ $slot }}
    </div>
</section>

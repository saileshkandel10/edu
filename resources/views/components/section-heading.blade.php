@props(['eyebrow' => null, 'title', 'desc' => null, 'dark' => false, 'align' => 'center'])
<div class="{{ $align === 'center' ? 'mx-auto text-center' : '' }} max-w-3xl">
    @if ($eyebrow)
        <p class="caption font-bold uppercase tracking-[0.14em] {{ $dark ? 'text-accent' : 'text-primary' }}">{{ $eyebrow }}</p>
    @endif
    <h2 class="h-section mt-2 {{ $dark ? '!text-white' : '' }}">{{ $title }}</h2>
    @if ($desc)
        <p class="lead mt-3 {{ $dark ? 'text-white/80' : 'text-muted' }} {{ $align === 'center' ? 'mx-auto' : '' }}">{{ $desc }}</p>
    @endif
</div>

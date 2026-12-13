@props(['title', 'desc' => null, 'dark' => false])
<div class="card mx-auto max-w-2xl p-10 text-center">
    <h3 class="h-card">{{ $title }}</h3>
    @if ($desc)
        <p class="mx-auto mt-2 text-muted">{{ $desc }}</p>
    @endif
    {{ $slot }}
</div>

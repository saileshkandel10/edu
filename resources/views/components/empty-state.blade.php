@props(['title', 'desc' => null, 'dark' => false, 'icon' => 'sparkles'])
<div class="card mx-auto max-w-2xl p-10 text-center">
    <span class="dash-icon-tile mx-auto bg-primary/10 text-primary">
        <x-icon :name="$icon" class="h-6 w-6" />
    </span>
    <h3 class="h-card mt-4">{{ $title }}</h3>
    @if ($desc)
        <p class="mx-auto mt-2 text-muted">{{ $desc }}</p>
    @endif
    {{ $slot }}
</div>

@props(['href' => '#', 'variant' => 'primary'])
<a href="{{ $href }}" {{ $attributes->merge(['class' => 'btn inline-flex items-center justify-center gap-2 rounded-xl px-5 py-3 transition ' . ($variant === 'primary' ? 'bg-primary text-white hover:bg-primary-dark' : ($variant === 'accent' ? 'bg-accent text-heading hover:brightness-95' : 'border border-line bg-white text-heading hover:border-primary hover:text-primary'))]) }}>
    {{ $slot }}
</a>

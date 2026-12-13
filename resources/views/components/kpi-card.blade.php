@props([
    'label', 'value' => 0, 'icon' => 'chart', 'tone' => 'primary',
    'sub' => null, 'href' => null, 'prefix' => '', 'suffix' => '',
    'spark' => [], 'delay' => 0,
])
{{-- Premium KPI card: tinted icon tile, animated count-up, optional
     sparkline. Values are always real aggregates from controllers. --}}
@php
    $tones = [
        'primary' => ['tile' => 'bg-primary/10 text-primary', 'stroke' => '#5A4BDA'],
        'dark' => ['tile' => 'bg-primary-light/70 text-primary-dark', 'stroke' => '#4437B8'],
        'secondary' => ['tile' => 'bg-secondary/10 text-secondary', 'stroke' => '#2E6ACC'],
        'accent' => ['tile' => 'bg-accent/15 text-accent', 'stroke' => '#FF6D0A'],
        'success' => ['tile' => 'bg-success/10 text-success', 'stroke' => '#16a34a'],
    ];
    $t = $tones[$tone] ?? $tones['primary'];
    $numeric = is_numeric($value);
    $sparkPoints = '';
    if (is_array($spark) && count($spark) > 1) {
        $max = max(1, max($spark));
        $sparkPoints = collect($spark)->values()->map(fn ($v, $i) =>
            round($i / (count($spark) - 1) * 96, 1).','.round(30 - ($v / $max) * 26, 1))->implode(' ');
    }
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    class="card dash-rise group relative block overflow-hidden p-5 {{ $href ? 'card-hover' : '' }}"
    style="animation-delay: {{ (int) $delay }}ms">
    <span class="pointer-events-none absolute -right-8 -top-8 h-24 w-24 rounded-full {{ $t['tile'] }} opacity-40 blur-2xl" aria-hidden="true"></span>
    <span class="relative flex items-start justify-between gap-3">
        <span class="dash-icon-tile {{ $t['tile'] }}"><x-icon :name="$icon" class="h-6 w-6" /></span>
        @if ($sparkPoints)
            <svg class="mt-1 h-8 w-24 shrink-0" viewBox="0 0 96 32" fill="none" aria-hidden="true">
                <polyline points="{{ $sparkPoints }}" stroke="{{ $t['stroke'] }}" stroke-width="2.2"
                          stroke-linecap="round" stroke-linejoin="round" opacity="0.85"/>
            </svg>
        @elseif ($href)
            <x-icon name="arrow-right" class="mt-1.5 h-4 w-4 text-muted transition group-hover:translate-x-0.5 group-hover:text-primary" />
        @endif
    </span>
    <span class="relative mt-3 block font-heading text-[28px] font-bold leading-none tracking-tight text-heading">
        @if ($numeric)
            <span x-data="countUp({{ (float) $value }}, @js($prefix), @js($suffix))" x-text="display">{{ $prefix }}{{ number_format((float) $value) }}{{ $suffix }}</span>
        @else
            {{ $value }}
        @endif
    </span>
    <span class="relative mt-1.5 block text-sm font-semibold text-heading">{{ $label }}</span>
    @if ($sub)
        <span class="relative caption mt-0.5 block text-muted">{{ $sub }}</span>
    @endif
</{{ $tag }}>

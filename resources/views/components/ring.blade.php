@props(['percent' => 0, 'size' => 112, 'label' => null, 'sub' => null, 'color' => '#5A4BDA'])
{{-- SVG progress ring (stroke-dasharray). Percent clamped 0-100. --}}
@php
    $pct = max(0, min(100, (float) $percent));
    $stroke = max(7, round($size / 11));
    $r = ($size - $stroke) / 2;
    $c = 2 * M_PI * $r;
    $filled = $c * $pct / 100;
@endphp
<div class="relative inline-flex shrink-0 items-center justify-center" style="width: {{ (int) $size }}px; height: {{ (int) $size }}px"
     role="img" aria-label="{{ $label ?? 'Progress' }}: {{ round($pct) }}%">
    <svg width="{{ (int) $size }}" height="{{ (int) $size }}" viewBox="0 0 {{ (int) $size }} {{ (int) $size }}" class="-rotate-90" aria-hidden="true">
        <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none"
                stroke="#EAECEF" stroke-width="{{ $stroke }}"/>
        <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none"
                stroke="{{ $color }}" stroke-width="{{ $stroke }}" stroke-linecap="round"
                stroke-dasharray="{{ round($filled, 2) }} {{ round($c, 2) }}" class="dash-ring-arc"/>
    </svg>
    <span class="absolute inset-0 flex flex-col items-center justify-center text-center">
        <span class="font-heading text-xl font-bold leading-none text-heading">{{ round($pct) }}%</span>
        @if ($sub)<span class="caption mt-1 px-2 leading-tight text-muted">{{ $sub }}</span>@endif
    </span>
</div>

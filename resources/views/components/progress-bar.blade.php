@props(['percent' => 0, 'tone' => 'primary', 'showLabel' => false])
@php
    $pct = max(0, min(100, (float) $percent));
    $gradients = [
        'primary' => 'linear-gradient(90deg,#4437B8,#5A4BDA)',
        'secondary' => 'linear-gradient(90deg,#2E6ACC,#5A4BDA)',
        'accent' => 'linear-gradient(90deg,#FF6D0A,#FF9A3D)',
        'success' => 'linear-gradient(90deg,#15803d,#22c55e)',
    ];
@endphp
<div class="flex items-center gap-2.5">
    <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-surface" role="progressbar"
         aria-valuenow="{{ round($pct) }}" aria-valuemin="0" aria-valuemax="100">
        <div class="dash-bar h-full rounded-full" style="width: {{ $pct }}%; background: {{ $gradients[$tone] ?? $gradients['primary'] }}"></div>
    </div>
    @if ($showLabel)
        <span class="shrink-0 font-heading text-sm font-bold text-heading">{{ round($pct) }}%</span>
    @endif
</div>

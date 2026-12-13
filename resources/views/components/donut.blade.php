@props(['segments' => [], 'centerValue' => null, 'centerLabel' => null, 'size' => 148, 'emptyText' => 'No data yet'])
{{-- Multi-segment donut with legend. Segments: [label, value, color]. --}}
@php
    $total = collect($segments)->sum(fn ($s) => max(0, (float) ($s['value'] ?? 0)));
    $stroke = 18;
    $r = ($size - $stroke) / 2;
    $c = 2 * M_PI * $r;
    $offset = 0;
    $arcs = [];
    foreach ($segments as $s) {
        $v = max(0, (float) ($s['value'] ?? 0));
        $len = $total > 0 ? $c * $v / $total : 0;
        $arcs[] = ['len' => max(0, $len - ($len > 3 ? 2.5 : 0)), 'offset' => -$offset, 'color' => $s['color'] ?? '#5A4BDA'];
        $offset += $len;
    }
@endphp
<div class="flex flex-wrap items-center gap-5">
    <div class="relative shrink-0" style="width: {{ (int) $size }}px; height: {{ (int) $size }}px"
         role="img" aria-label="{{ $centerLabel ?? 'Breakdown' }}: {{ $total > 0 ? collect($segments)->map(fn ($s) => $s['label'].' '.$s['value'])->implode(', ') : $emptyText }}">
        <svg width="{{ (int) $size }}" height="{{ (int) $size }}" viewBox="0 0 {{ (int) $size }} {{ (int) $size }}" class="-rotate-90" aria-hidden="true">
            <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none" stroke="#EAECEF" stroke-width="{{ $stroke }}"/>
            @foreach ($arcs as $arc)
                @if ($arc['len'] > 0)
                    <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none"
                            stroke="{{ $arc['color'] }}" stroke-width="{{ $stroke }}"
                            stroke-dasharray="{{ round($arc['len'], 2) }} {{ round($c, 2) }}"
                            stroke-dashoffset="{{ round($arc['offset'], 2) }}" class="dash-ring-arc"/>
                @endif
            @endforeach
        </svg>
        <span class="absolute inset-0 flex flex-col items-center justify-center text-center">
            <span class="font-heading text-2xl font-bold leading-none text-heading">{{ $centerValue ?? number_format($total) }}</span>
            @if ($centerLabel)<span class="caption mt-1 px-3 leading-tight text-muted">{{ $centerLabel }}</span>@endif
        </span>
    </div>
    <ul class="min-w-36 flex-1 space-y-2">
        @forelse ($segments as $s)
            <li class="flex items-center gap-2.5 text-sm">
                <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $s['color'] ?? '#5A4BDA' }}" aria-hidden="true"></span>
                <span class="min-w-0 flex-1 truncate font-medium text-heading">{{ $s['label'] }}</span>
                <span class="font-heading font-bold text-heading">{{ number_format((float) $s['value']) }}</span>
                <span class="caption w-11 text-right text-muted">{{ $total > 0 ? round($s['value'] / $total * 100) : 0 }}%</span>
            </li>
        @empty
            <li class="text-sm text-muted">{{ $emptyText }}</li>
        @endforelse
    </ul>
</div>

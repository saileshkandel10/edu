@props(['points' => [], 'color' => '#5A4BDA', 'prefix' => '', 'emptyText' => 'No data yet — activity will appear here.'])
{{-- SVG area/sparkline chart for a daily time series.
     Points: [label, value]. All-zero series shows a flat baseline. --}}
@php
    $values = collect($points)->map(fn ($p) => (float) ($p['value'] ?? 0));
    $max = $values->max() ?: 0;
    $w = 640; $h = 180; $padX = 8; $padTop = 14; $padBottom = 26;
    $n = max(1, $values->count());
    $coords = $values->values()->map(function ($v, $i) use ($n, $w, $h, $padX, $padTop, $padBottom, $max) {
        $x = $n === 1 ? $w / 2 : $padX + $i / ($n - 1) * ($w - $padX * 2);
        $y = $max > 0
            ? $padTop + (1 - $v / $max) * ($h - $padTop - $padBottom)
            : $h - $padBottom;
        return [round($x, 1), round($y, 1)];
    });
    $line = $coords->map(fn ($c) => $c[0].','.$c[1])->implode(' ');
    $area = $coords->isEmpty() ? '' : $coords->first()[0].','.($h - $padBottom).' '.$line.' '.$coords->last()[0].','.($h - $padBottom);
    $uid = 'area'.substr(md5($line.$color), 0, 8);
    $labels = collect($points)->pluck('label');
@endphp
<div>
    <div class="overflow-x-auto">
        <svg viewBox="0 0 {{ $w }} {{ $h }}" class="h-44 w-full min-w-80" role="img"
             aria-label="Trend chart. Peak {{ $prefix }}{{ number_format($max) }}. {{ $max <= 0 ? $emptyText : '' }}">
            <defs>
                <linearGradient id="{{ $uid }}" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="{{ $color }}" stop-opacity="0.28"/>
                    <stop offset="100%" stop-color="{{ $color }}" stop-opacity="0.02"/>
                </linearGradient>
            </defs>
            @foreach ([0.25, 0.5, 0.75, 1] as $f)
                <line x1="{{ $padX }}" x2="{{ $w - $padX }}"
                      y1="{{ $padTop + $f * ($h - $padTop - $padBottom) }}" y2="{{ $padTop + $f * ($h - $padTop - $padBottom) }}"
                      stroke="#EAECEF" stroke-width="1" stroke-dasharray="3 5"/>
            @endforeach
            @if ($area)
                <polygon points="{{ $area }}" fill="url(#{{ $uid }})"/>
                <polyline points="{{ $line }}" fill="none" stroke="{{ $color }}" stroke-width="2.6"
                          stroke-linecap="round" stroke-linejoin="round"/>
                @foreach ($coords as $i => $c)
                    @if ($values[$i] > 0)
                        <circle cx="{{ $c[0] }}" cy="{{ $c[1] }}" r="3.4" fill="#fff" stroke="{{ $color }}" stroke-width="2.2">
                            <title>{{ $labels[$i] ?? '' }}: {{ $prefix }}{{ number_format($values[$i]) }}</title>
                        </circle>
                    @endif
                @endforeach
            @endif
            @if ($max > 0)
                <text x="{{ $padX }}" y="11" font-size="11" font-weight="600" fill="#64748B">Peak {{ $prefix }}{{ number_format($max) }}</text>
            @endif
        </svg>
    </div>
    <div class="mt-1 flex justify-between text-xs font-medium text-muted" aria-hidden="true">
        <span>{{ $labels->first() }}</span>
        <span>{{ $labels->get(intdiv(max(0, $labels->count() - 1), 2)) }}</span>
        <span>{{ $labels->last() }}</span>
    </div>
    @if ($max <= 0)
        <p class="caption mt-2 flex items-center gap-1.5 text-muted">
            <x-icon name="chart" class="h-4 w-4" /> {{ $emptyText }}
        </p>
    @endif
</div>

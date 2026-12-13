@props(['items' => [], 'emptyText' => 'No data yet', 'prefix' => '', 'suffix' => ''])
{{-- Horizontal CSS bar chart. Items: [label, value, sub?, color?].
     Bar length is relative to the largest value; zero state is honest. --}}
@php $max = collect($items)->max(fn ($i) => (float) ($i['value'] ?? 0)) ?: 0; @endphp
@if (empty($items) || $max <= 0)
    <div class="flex items-center gap-3 rounded-2xl border border-dashed border-line bg-surface px-4 py-5">
        <span class="dash-icon-tile bg-primary/10 text-primary"><x-icon name="chart" class="h-5 w-5" /></span>
        <p class="text-sm text-muted">{{ $emptyText }}</p>
    </div>
@else
    <ul class="space-y-3.5">
        @foreach ($items as $i => $item)
            @php $pct = $max > 0 ? max(2, round($item['value'] / $max * 100)) : 0; @endphp
            <li>
                <div class="flex items-baseline justify-between gap-3">
                    <span class="min-w-0 truncate text-sm font-semibold text-heading">{{ $item['label'] }}</span>
                    <span class="shrink-0 font-heading text-sm font-bold text-heading">
                        {{ $prefix }}{{ is_numeric($item['value']) ? number_format((float) $item['value']) : $item['value'] }}{{ $suffix }}
                        @if (! empty($item['sub']))<span class="caption font-medium text-muted">· {{ $item['sub'] }}</span>@endif
                    </span>
                </div>
                <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-surface" role="img"
                     aria-label="{{ $item['label'] }}: {{ $item['value'] }}">
                    <div class="dash-bar h-full rounded-full"
                         style="width: {{ $pct }}%; animation-delay: {{ $i * 70 }}ms;
                                background: linear-gradient(90deg, {{ $item['color'] ?? '#4437B8' }}, {{ $item['color2'] ?? '#5A4BDA' }});"></div>
                </div>
            </li>
        @endforeach
    </ul>
@endif

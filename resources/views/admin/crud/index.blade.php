@extends('layouts.admin')
@section('title', $config['plural'])
@section('heading', $config['plural'])
@section('content')
    <div class="card p-5 sm:p-6">
        <div class="mb-5 flex flex-wrap items-center gap-3">
            <form method="GET" class="flex flex-wrap items-center gap-2" role="search">
                <input type="search" name="q" value="{{ $search }}" placeholder="Search {{ strtolower($config['plural']) }}…"
                       class="input" style="width:14rem" aria-label="Search">
                @if (array_key_exists('status', $config['fields']))
                    <select name="status" class="input" style="width:10rem" aria-label="Filter by status">
                        <option value="">All statuses</option>
                        @foreach (($config['fields']['status']['options'] ?? []) as $value => $label)
                            <option value="{{ $value }}" @selected($statusFilter === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                @endif
                @if (array_key_exists('featured', $config['fields']))
                    <label class="flex items-center gap-2 text-sm font-medium">
                        <input type="checkbox" name="featured" value="1" @checked($featuredFilter === '1')
                               class="h-4 w-4 rounded border-line text-primary">
                        Featured only
                    </label>
                @endif
                <button type="submit" class="btn rounded-xl bg-navy px-4 py-2.5 text-white">Filter</button>
                @if ($search || $statusFilter || $featuredFilter)
                    <a href="{{ route($config['route'].'.index') }}" class="caption font-semibold text-primary underline">Clear</a>
                @endif
            </form>
            <a href="{{ route($config['route'].'.create') }}"
               class="btn ml-auto rounded-xl bg-primary px-4 py-2.5 text-white transition hover:bg-primary-dark">
                + New {{ $config['singular'] }}
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead>
                    <tr class="border-b border-line text-muted">
                        @foreach ($config['columns'] as $label => $key)
                            <th class="px-3 py-2.5 font-semibold">{{ $label }}</th>
                        @endforeach
                        <th class="px-3 py-2.5 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr class="border-b border-line/70 last:border-0 hover:bg-canvas">
                            @foreach ($config['columns'] as $label => $key)
                                <td class="px-3 py-3">
                                    @php
                                        $value = data_get($item, str_replace(['badge:', 'bool:', 'money:', 'date:'], '', $key));
                                    @endphp
                                    @if (str_starts_with($key, 'badge:'))
                                        <span class="chip {{ in_array($value, ['published', 'approved', 'scheduled', 'live', 'both', 'new'], true) ? 'bg-success/10 text-success' : 'bg-canvas text-muted' }}">
                                            {{ $value ? ucwords(str_replace('-', ' ', $value)) : '—' }}
                                        </span>
                                    @elseif (str_starts_with($key, 'bool:'))
                                        {{ $value ? '★ Yes' : '—' }}
                                    @elseif (str_starts_with($key, 'money:'))
                                        {{ $value !== null ? 'NPR '.number_format((float) $value, 2) : 'To be announced' }}
                                    @elseif (str_starts_with($key, 'date:'))
                                        {{ $value ? \Illuminate\Support\Carbon::parse($value)->format('d M Y') : 'To be announced' }}
                                    @else
                                        {{ $value ?? '—' }}
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-3 py-3">
                                <div class="flex justify-end gap-2">
                                    @foreach (($config['row_actions'] ?? []) as [$actionLabel, $actionRoute])
                                        <a href="{{ route($actionRoute, $item->id) }}"
                                           class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:border-primary hover:text-primary">{{ $actionLabel }}</a>
                                    @endforeach
                                    <a href="{{ route($config['route'].'.edit', $item->id) }}"
                                       class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:border-primary hover:text-primary">Edit</a>
                                    <form method="POST" action="{{ route($config['route'].'.destroy', $item->id) }}"
                                          onsubmit="return confirm('Delete this {{ strtolower($config['singular']) }}? This cannot be undone from the admin panel.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($config['columns']) + 1 }}" class="px-3 py-10 text-center text-muted">
                                No {{ strtolower($config['plural']) }} found.
                                <a href="{{ route($config['route'].'.create') }}" class="font-semibold text-primary underline">Create the first one</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="mt-5">{{ $items->links() }}</div>
        @endif
    </div>
@endsection

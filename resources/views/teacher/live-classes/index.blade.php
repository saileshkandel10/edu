@extends('layouts.teacher')
@section('title', 'My Live Classes')
@section('heading', 'My Live Classes')
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <p class="caption flex-1 text-muted">Students join from 15 minutes before start. Meeting links are private — only you and enrolled students (via Join) can reach them.</p>
        <a href="{{ route('teacher.live-classes.create') }}" class="btn rounded-xl bg-primary px-4 py-2.5 text-white hover:bg-primary-dark">+ Schedule class</a>
    </div>
    <div class="card p-5 sm:p-6">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead><tr class="border-b border-line text-muted">
                    <th class="px-3 py-2.5 font-semibold">Class</th><th class="px-3 py-2.5 font-semibold">Schedule (NPT)</th>
                    <th class="px-3 py-2.5 font-semibold">Platform</th><th class="px-3 py-2.5 font-semibold">Joined</th>
                    <th class="px-3 py-2.5 font-semibold">Status</th><th class="px-3 py-2.5 text-right font-semibold">Actions</th>
                </tr></thead>
                <tbody>
                @forelse ($classes as $class)
                    <tr class="border-b border-line/70 last:border-0 hover:bg-canvas">
                        <td class="px-3 py-3"><p class="font-semibold">{{ $class->title }}</p>
                            <p class="caption text-muted">{{ $class->course?->title ?? 'No course linked' }}@if ($class->topic) · {{ $class->topic }}@endif</p>
                            @if (! $class->meeting_link && $class->status === 'scheduled')<span class="chip bg-accent/15 text-heading">No meeting link yet</span>@endif
                        </td>
                        <td class="px-3 py-3">{{ $class->when_label }}</td>
                        <td class="px-3 py-3">{{ $class->platform_label ?? '—' }}</td>
                        <td class="px-3 py-3">{{ $class->attendance_count }}</td>
                        <td class="px-3 py-3"><span class="chip {{ $class->status === 'scheduled' ? 'bg-success/10 text-success' : 'bg-canvas text-muted' }}">{{ $class->state_label }}</span></td>
                        <td class="px-3 py-3">
                            <div class="flex flex-wrap justify-end gap-1.5">
                                <a href="{{ route('teacher.live-classes.edit', $class) }}" class="rounded-lg border border-line px-2.5 py-1 text-xs font-semibold hover:border-primary hover:text-primary">Edit</a>
                                <a href="{{ route('teacher.live-classes.attendance', $class) }}" class="rounded-lg border border-line px-2.5 py-1 text-xs font-semibold hover:border-primary hover:text-primary">Attendance</a>
                                @if ($class->starts_at && $class->status === 'scheduled')
                                    <form method="POST" action="{{ route('teacher.live-classes.duplicate-weekly', $class) }}" class="flex gap-1">
                                        @csrf
                                        <select name="weeks" class="rounded-lg border border-line px-1 py-1 text-xs" aria-label="Weeks"><option value="4">4 wks</option><option value="8">8 wks</option></select>
                                        <button class="rounded-lg border border-line px-2.5 py-1 text-xs font-semibold hover:border-primary hover:text-primary">Duplicate weekly</button>
                                    </form>
                                    <form method="POST" action="{{ route('teacher.live-classes.cancel', $class) }}" onsubmit="return confirm('Cancel this class? Enrolled students will see the cancellation.')">
                                        @csrf<button class="rounded-lg border border-red-200 px-2.5 py-1 text-xs font-semibold text-red-600 hover:bg-red-50">Cancel</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-10 text-center text-muted">No live classes yet. <a href="{{ route('teacher.live-classes.create') }}" class="font-semibold text-primary underline">Schedule the first one</a>.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($classes->hasPages())<div class="mt-5">{{ $classes->links() }}</div>@endif
    </div>
@endsection

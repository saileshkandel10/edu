@extends('layouts.admin')
@section('title', 'Attendance — '.$liveClass->title)
@section('heading', 'Attendance')
@section('content')
<div class="card p-5 sm:p-6">
    <div class="flex flex-wrap items-start gap-3">
        <div class="min-w-0 flex-1">
            <h2 class="h-card">{{ $liveClass->title }}</h2>
            <p class="caption mt-1 text-muted">
                {{ $liveClass->schedule_label }} · {{ $liveClass->effective_duration }} min
                @if ($liveClass->platform_label) · {{ $liveClass->platform_label }} @endif
                @if ($liveClass->course) · {{ $liveClass->course->title }} @endif
                @if ($liveClass->program) · {{ $liveClass->program->name }} @endif
                · {{ $liveClass->teacher?->name ?? 'Teacher TBA' }}
                · <span class="chip bg-canvas text-muted">{{ $liveClass->state_label }}</span>
            </p>
            <p class="caption mt-1 text-muted">Attendance is recorded when a student clicks Join (15 min before class until it ends).</p>
        </div>
        <a href="{{ route('admin.live-classes.attendance-csv', $liveClass) }}" class="btn rounded-xl bg-primary px-4 py-2.5 text-white hover:bg-primary-dark">Export CSV</a>
        <a href="{{ route('admin.live-classes.timetable') }}" class="btn rounded-xl border border-line bg-white px-4 py-2.5 text-heading hover:border-primary hover:text-primary">← Timetable</a>
    </div>

    <div class="mt-5 overflow-x-auto">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead>
                <tr class="border-b border-line text-muted">
                    <th class="px-3 py-2.5 font-semibold">Student</th>
                    <th class="px-3 py-2.5 font-semibold">Email</th>
                    <th class="px-3 py-2.5 font-semibold">Phone / WhatsApp</th>
                    <th class="px-3 py-2.5 font-semibold">Joined at (NPT)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($liveClass->attendance as $row)
                    <tr class="border-b border-line/70 last:border-0 hover:bg-canvas">
                        <td class="px-3 py-3 font-semibold text-heading">{{ $row->user?->name ?? 'Deleted student' }}</td>
                        <td class="px-3 py-3">{{ $row->user?->email }}</td>
                        <td class="px-3 py-3">{{ $row->user?->phone ?? '—' }}</td>
                        <td class="px-3 py-3">{{ $row->joined_at->copy()->timezone('Asia/Kathmandu')->format('d M Y, h:i A') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-3 py-6 text-center text-muted">No students have joined yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="caption mt-4 text-muted">{{ $liveClass->attendance->count() }} student(s) joined.</p>
</div>
@endsection

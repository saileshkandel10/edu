@extends('layouts.teacher')
@section('title', 'Attendance')
@section('heading', 'Attendance')
@section('content')
    <div class="card p-5 sm:p-6">
        <div class="flex flex-wrap items-center gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="font-heading text-lg font-bold">{{ $liveClass->title }}</h2>
                <p class="caption text-muted">{{ $liveClass->schedule_label }}@if ($liveClass->course) · {{ $liveClass->course->title }}@endif · {{ $liveClass->attendance->count() }} joined</p>
            </div>
            <a href="{{ route('teacher.live-classes.attendance-csv', $liveClass) }}" class="btn rounded-xl bg-navy px-4 py-2.5 text-sm text-white">Download CSV</a>
            <a href="{{ route('teacher.live-classes.index') }}" class="btn rounded-xl border border-line px-4 py-2.5 text-sm hover:border-primary hover:text-primary">Back</a>
        </div>
        <div class="mt-5 overflow-x-auto">
            <table class="w-full min-w-[560px] text-left text-sm">
                <thead><tr class="border-b border-line text-muted"><th class="px-3 py-2.5 font-semibold">Student</th><th class="px-3 py-2.5 font-semibold">Email</th><th class="px-3 py-2.5 font-semibold">Phone</th><th class="px-3 py-2.5 font-semibold">Joined (NPT)</th></tr></thead>
                <tbody>
                @forelse ($liveClass->attendance as $row)
                    <tr class="border-b border-line/70 last:border-0">
                        <td class="px-3 py-3 font-semibold">{{ $row->user?->name }}</td>
                        <td class="px-3 py-3">{{ $row->user?->email }}</td>
                        <td class="px-3 py-3">{{ $row->user?->phone ?? '—' }}</td>
                        <td class="px-3 py-3">{{ $row->joined_at->timezone('Asia/Kathmandu')->format('d M Y, h:i A') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-3 py-10 text-center text-muted">No students have joined yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

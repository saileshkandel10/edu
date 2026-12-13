@extends('layouts.admin')
@section('title', 'Student progress — '.$course->title)
@section('content')
<p class="caption"><a href="{{ route('admin.curriculum.show', $course) }}" class="font-semibold text-primary underline">← {{ $course->title }} curriculum</a></p>
<h1 class="mt-2 font-heading text-2xl font-bold text-heading">Student progress</h1>
<p class="caption mt-1 text-muted">{{ $total }} published lesson(s) in this course.</p>
<div class="mt-6 overflow-x-auto rounded-2xl border border-line bg-white shadow-sm">
    <table class="w-full text-left text-[15px]">
        <thead><tr class="border-b border-line text-muted">
            <th class="px-4 py-3 font-semibold">Student</th><th class="px-4 py-3 font-semibold">Lessons completed</th>
            <th class="px-4 py-3 font-semibold">Progress</th><th class="px-4 py-3 font-semibold">Enrolment</th>
        </tr></thead>
        <tbody>
        @forelse ($students as $enrolment)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3"><span class="font-semibold text-heading">{{ $enrolment->user?->name }}</span>
                    <span class="caption block text-muted">{{ $enrolment->user?->email }} · {{ $enrolment->user?->phone }}</span></td>
                <td class="px-4 py-3">{{ $enrolment->completed_lessons }}/{{ $total }}</td>
                <td class="px-4 py-3">
                    <span class="flex items-center gap-2">
                        <span class="h-2 w-32 overflow-hidden rounded-full bg-canvas"><span class="block h-full bg-success" style="width: {{ $enrolment->percent }}%"></span></span>
                        {{ $enrolment->percent }}%
                    </span>
                </td>
                <td class="px-4 py-3"><span class="chip {{ $enrolment->status_badge_classes }}">{{ $enrolment->status_label }}</span></td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-4 py-6 text-muted">No approved students yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection

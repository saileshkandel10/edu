@extends('layouts.teacher')
@section('title', 'Students · '.$course->title)
@section('heading', 'Enrolled Students')
@section('content')
    <div class="card p-5 sm:p-6">
        <div class="flex flex-wrap items-center gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="font-heading text-lg font-bold">{{ $course->title }}</h2>
                <p class="caption text-muted">{{ $students->count() }} enrolled · {{ $total }} published lesson(s)</p>
            </div>
            <a href="{{ route('teacher.students.index') }}" class="btn rounded-xl border border-line px-4 py-2.5 text-sm hover:border-primary hover:text-primary">Back</a>
        </div>
        <div class="mt-5 overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead><tr class="border-b border-line text-muted">
                    <th class="px-3 py-2.5 font-semibold">Student</th><th class="px-3 py-2.5 font-semibold">Program / Semester / University</th>
                    <th class="px-3 py-2.5 font-semibold">Progress</th><th class="px-3 py-2.5 font-semibold">Classes attended</th><th class="px-3 py-2.5 font-semibold">Contact</th>
                </tr></thead>
                <tbody>
                @forelse ($students as $enrolment)
                    <tr class="border-b border-line/70 last:border-0 hover:bg-canvas">
                        <td class="px-3 py-3"><p class="font-semibold">{{ $enrolment->user->name }}</p><p class="caption text-muted">{{ $enrolment->user->email }}</p></td>
                        <td class="px-3 py-3">{{ $enrolment->user->study_label ?? '—' }}</td>
                        <td class="px-3 py-3">
                            <div class="h-2 w-28 overflow-hidden rounded-full bg-canvas"><div class="h-full rounded-full bg-primary" style="width: {{ $enrolment->percent }}%"></div></div>
                            <span class="caption text-muted">{{ $enrolment->percent }}% ({{ $enrolment->completed_lessons }}/{{ $total }})</span>
                        </td>
                        <td class="px-3 py-3">{{ $enrolment->attendance_count }}</td>
                        <td class="px-3 py-3">
                            @if ($enrolment->user->whatsapp_url)
                                <a href="{{ $enrolment->user->whatsapp_url }}" target="_blank" rel="noopener" class="font-semibold text-primary underline">WhatsApp</a>
                            @else — @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-3 py-10 text-center text-muted">No enrolled students yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

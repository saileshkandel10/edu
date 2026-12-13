@extends('layouts.admin')
@section('title', 'Enrolments')
@section('heading', 'Enrolments')
@section('content')
    <form method="GET" class="card mb-5 grid gap-3 p-4 md:grid-cols-5">
        <input name="search" value="{{ request('search') }}" class="input" placeholder="Search student name, email, phone">
        <select name="status" class="input">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <select name="course_id" class="input">
            <option value="">All courses</option>
            @foreach ($courses as $course)
                <option value="{{ $course->id }}" @selected(request('course_id') == $course->id)>{{ $course->title }}</option>
            @endforeach
        </select>
        <select name="program_id" class="input">
            <option value="">All programs</option>
            @foreach ($programs as $program)
                <option value="{{ $program->id }}" @selected(request('program_id') == $program->id)>{{ $program->name }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" class="btn flex-1 rounded-xl bg-primary px-4 py-2.5 text-white hover:bg-primary-dark">Filter</button>
            <a href="{{ route('admin.enrolments.index') }}" class="btn rounded-xl border border-line px-4 py-2.5 text-heading">Reset</a>
        </div>
    </form>

    @if ($pendingCount > 0)
        <p class="mb-4 rounded-xl border border-accent/50 bg-accent/10 px-4 py-3 text-sm font-semibold text-heading">
            {{ $pendingCount }} enrolment request(s) waiting for review.
        </p>
    @endif

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead><tr class="border-b border-line text-muted">
                <th class="px-4 py-3 font-semibold">Student</th>
                <th class="px-4 py-3 font-semibold">Course</th>
                <th class="px-4 py-3 font-semibold">Requested</th>
                <th class="px-4 py-3 font-semibold">Status</th>
                <th class="px-4 py-3 font-semibold">Action</th>
            </tr></thead>
            <tbody>
            @forelse ($enrolments as $enrolment)
                <tr class="border-b border-line last:border-0 hover:bg-canvas">
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.enrolments.show', $enrolment) }}" class="font-semibold text-heading hover:text-primary">{{ $enrolment->user?->name }}</a>
                        <span class="caption block text-muted">{{ $enrolment->user?->program?->name }}{{ $enrolment->user?->semester_number ? ' · '.\App\Models\Semester::ordinalName($enrolment->user->semester_number) : '' }} · {{ $enrolment->user?->phone }}</span>
                    </td>
                    <td class="px-4 py-3">{{ $enrolment->course?->title }}</td>
                    <td class="px-4 py-3">{{ $enrolment->requested_at?->timezone('Asia/Kathmandu')->format('d M Y') }}</td>
                    <td class="px-4 py-3"><span class="chip {{ $enrolment->status_badge_classes }}">{{ $enrolment->status_label }}</span></td>
                    <td class="px-4 py-3"><a href="{{ route('admin.enrolments.show', $enrolment) }}" class="font-semibold text-primary underline">Review</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-muted">No enrolments match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $enrolments->links() }}</div>
@endsection

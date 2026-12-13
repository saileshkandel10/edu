@extends('layouts.admin')
@section('title', 'Students')
@section('heading', 'Students')
@section('content')
    <form method="GET" class="card mb-5 grid gap-3 p-4 md:grid-cols-4">
        <input name="search" value="{{ request('search') }}" class="input md:col-span-2" placeholder="Search name, email, phone">
        <select name="program_id" class="input">
            <option value="">All programs</option>
            @foreach ($programs as $program)
                <option value="{{ $program->id }}" @selected(request('program_id') == $program->id)>{{ $program->name }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" class="btn flex-1 rounded-xl bg-primary px-4 py-2.5 text-white hover:bg-primary-dark">Filter</button>
            <a href="{{ route('admin.students.index') }}" class="btn rounded-xl border border-line px-4 py-2.5 text-heading">Reset</a>
        </div>
    </form>
    <div class="card overflow-x-auto">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead><tr class="border-b border-line text-muted">
                <th class="px-4 py-3 font-semibold">Student</th>
                <th class="px-4 py-3 font-semibold">Program</th>
                <th class="px-4 py-3 font-semibold">University</th>
                <th class="px-4 py-3 font-semibold">Enrolments</th>
                <th class="px-4 py-3 font-semibold">Registered</th>
            </tr></thead>
            <tbody>
            @forelse ($students as $student)
                <tr class="border-b border-line last:border-0 hover:bg-canvas">
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.students.show', $student) }}" class="font-semibold text-heading hover:text-primary">{{ $student->name }}</a>
                        <span class="caption block text-muted">{{ $student->email }} · {{ $student->phone }}</span>
                    </td>
                    <td class="px-4 py-3">{{ $student->program?->name }}{{ $student->semester_number ? ' · '.\App\Models\Semester::ordinalName($student->semester_number) : '' }}</td>
                    <td class="px-4 py-3">{{ $student->university }}</td>
                    <td class="px-4 py-3">{{ $student->enrolments_count }}</td>
                    <td class="px-4 py-3">{{ $student->created_at->format('d M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-muted">No students registered yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $students->links() }}</div>
@endsection

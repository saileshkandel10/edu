@extends('layouts.teacher')
@section('title', 'My Study Materials')
@section('heading', 'My Study Materials')
@section('content')
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <p class="caption flex-1 text-muted">Published + free materials download publicly; drafts stay hidden. Link a material to one of your courses to organise it.</p>
        <a href="{{ route('teacher.materials.create') }}" class="btn rounded-xl bg-primary px-4 py-2.5 text-white hover:bg-primary-dark">+ New material</a>
    </div>
    <div class="card p-5 sm:p-6">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] text-left text-sm">
                <thead><tr class="border-b border-line text-muted">
                    <th class="px-3 py-2.5 font-semibold">Title</th><th class="px-3 py-2.5 font-semibold">Category</th>
                    <th class="px-3 py-2.5 font-semibold">Course</th><th class="px-3 py-2.5 font-semibold">Free</th>
                    <th class="px-3 py-2.5 font-semibold">Status</th><th class="px-3 py-2.5 text-right font-semibold">Actions</th>
                </tr></thead>
                <tbody>
                @forelse ($materials as $material)
                    <tr class="border-b border-line/70 last:border-0 hover:bg-canvas">
                        <td class="px-3 py-3 font-semibold">{{ $material->title }}</td>
                        <td class="px-3 py-3">{{ $material->category_label }}</td>
                        <td class="px-3 py-3">{{ $material->course?->title ?? '—' }}</td>
                        <td class="px-3 py-3">{{ $material->is_free ? '★ Yes' : '—' }}</td>
                        <td class="px-3 py-3"><span class="chip {{ $material->status === 'published' ? 'bg-success/10 text-success' : 'bg-canvas text-muted' }}">{{ ucfirst($material->status) }}</span></td>
                        <td class="px-3 py-3"><div class="flex justify-end gap-2">
                            <a href="{{ route('teacher.materials.edit', $material) }}" class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:border-primary hover:text-primary">Edit</a>
                            <form method="POST" action="{{ route('teacher.materials.destroy', $material) }}" onsubmit="return confirm('Delete this study material?')">
                                @csrf @method('DELETE')
                                <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">Delete</button>
                            </form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-10 text-center text-muted">No materials yet. <a href="{{ route('teacher.materials.create') }}" class="font-semibold text-primary underline">Add the first one</a>.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($materials->hasPages())<div class="mt-5">{{ $materials->links() }}</div>@endif
    </div>
@endsection

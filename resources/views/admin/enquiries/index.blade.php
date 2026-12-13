@extends('layouts.admin')
@section('title', 'Enquiries')
@section('heading', 'Enquiries')
@section('content')
    <div class="card p-5 sm:p-6">
        <form method="GET" class="mb-5 flex flex-wrap items-center gap-2" role="search">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search name, email, phone, message…"
                   class="input" style="width:16rem" aria-label="Search enquiries">
            <select name="status" class="input" style="width:10rem" aria-label="Filter by status">
                <option value="">All statuses</option>
                @foreach (['new', 'read', 'replied', 'closed'] as $status)
                    <option value="{{ $status }}" @selected($statusFilter === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <select name="type" class="input" style="width:10rem" aria-label="Filter by type">
                <option value="">All types</option>
                @foreach (['general', 'course', 'notify', 'contact'] as $type)
                    <option value="{{ $type }}" @selected($typeFilter === $type)>{{ ucfirst($type) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn rounded-xl bg-navy px-4 py-2.5 text-white">Filter</button>
            @if ($newCount > 0)
                <span class="chip bg-accent/20 text-heading">{{ $newCount }} new</span>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead>
                    <tr class="border-b border-line text-muted">
                        <th class="px-3 py-2.5 font-semibold">From</th>
                        <th class="px-3 py-2.5 font-semibold">Subject</th>
                        <th class="px-3 py-2.5 font-semibold">Type</th>
                        <th class="px-3 py-2.5 font-semibold">Received</th>
                        <th class="px-3 py-2.5 font-semibold">Status</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($enquiries as $enquiry)
                        <tr class="border-b border-line/70 last:border-0 hover:bg-canvas {{ $enquiry->status === 'new' ? 'font-semibold' : '' }}">
                            <td class="px-3 py-3">
                                {{ $enquiry->name }}
                                <span class="caption block font-normal text-muted">{{ $enquiry->email ?: $enquiry->phone }}</span>
                            </td>
                            <td class="px-3 py-3">{{ $enquiry->subject ?: \Illuminate\Support\Str::limit($enquiry->message, 50) }}</td>
                            <td class="px-3 py-3"><span class="chip bg-canvas text-muted">{{ ucfirst($enquiry->type) }}</span></td>
                            <td class="px-3 py-3">{{ $enquiry->created_at->diffForHumans() }}</td>
                            <td class="px-3 py-3">
                                <span class="chip {{ $enquiry->status === 'new' ? 'bg-accent/20 text-heading' : 'bg-canvas text-muted' }}">{{ ucfirst($enquiry->status) }}</span>
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.enquiries.show', $enquiry) }}"
                                       class="rounded-lg border border-line px-3 py-1.5 text-xs font-semibold hover:border-primary hover:text-primary">View</a>
                                    <form method="POST" action="{{ route('admin.enquiries.destroy', $enquiry) }}"
                                          onsubmit="return confirm('Delete this enquiry?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-10 text-center text-muted">No enquiries found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($enquiries->hasPages())
            <div class="mt-5">{{ $enquiries->links() }}</div>
        @endif
    </div>
@endsection

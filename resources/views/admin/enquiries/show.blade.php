@extends('layouts.admin')
@section('title', 'Enquiry')
@section('heading', 'Enquiry')
@section('content')
    <div class="card mx-auto max-w-3xl p-6 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="font-heading text-xl font-bold">{{ $enquiry->subject ?: ucfirst($enquiry->type).' enquiry' }}</h2>
                <p class="caption mt-1 text-muted">
                    From {{ $enquiry->name }}
                    @if ($enquiry->email) · <a class="text-primary underline" href="mailto:{{ $enquiry->email }}">{{ $enquiry->email }}</a> @endif
                    @if ($enquiry->phone) · {{ $enquiry->phone }} @endif
                    · {{ $enquiry->created_at->format('d M Y, h:i A') }}
                </p>
                @if ($enquiry->course)
                    <p class="caption mt-1 text-muted">Course: <strong>{{ $enquiry->course->title }}</strong></p>
                @endif
                @if ($enquiry->liveClass)
                    <p class="caption mt-1 text-muted">Live class: <strong>{{ $enquiry->liveClass->title }}</strong> ({{ $enquiry->liveClass->schedule_label }})</p>
                @endif
                @if ($enquiry->program_label || $enquiry->semester_label)
                    <p class="caption mt-1 text-muted">Program / semester: <strong>{{ collect([$enquiry->program_label, $enquiry->semester_label])->filter()->join(' · ') }}</strong></p>
                @endif
                @if ($enquiry->source)
                    <p class="caption mt-1 text-muted">Source: {{ $enquiry->source }}</p>
                @endif
            </div>
            <span class="chip {{ $enquiry->status === 'new' ? 'bg-accent/20 text-heading' : 'bg-canvas text-muted' }}">{{ ucfirst($enquiry->status) }}</span>
        </div>

        <div class="mt-6 whitespace-pre-line rounded-xl bg-canvas p-5 text-sm leading-relaxed">{{ $enquiry->message }}</div>

        <div class="mt-6 flex flex-wrap items-center gap-2">
            @foreach (['read' => 'Mark read', 'replied' => 'Mark replied', 'closed' => 'Close', 'new' => 'Mark new'] as $status => $label)
                @if ($enquiry->status !== $status)
                    <form method="POST" action="{{ route('admin.enquiries.status', $enquiry) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="{{ $status }}">
                        <button type="submit" class="btn rounded-xl border border-line px-4 py-2 hover:border-primary hover:text-primary">{{ $label }}</button>
                    </form>
                @endif
            @endforeach
            @if ($enquiry->phone)
                <a href="https://wa.me/{{ preg_replace('/\D+/', '', $enquiry->phone) }}" target="_blank" rel="noopener"
                   class="btn rounded-xl bg-success px-4 py-2 text-white">Reply on WhatsApp</a>
            @endif
            <form method="POST" action="{{ route('admin.enquiries.destroy', $enquiry) }}" class="ml-auto"
                  onsubmit="return confirm('Delete this enquiry?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn rounded-xl border border-red-200 px-4 py-2 text-red-600 hover:bg-red-50">Delete</button>
            </form>
        </div>

        <a href="{{ route('admin.enquiries.index') }}" class="caption mt-6 inline-block font-semibold text-primary underline">← Back to enquiries</a>
    </div>
@endsection

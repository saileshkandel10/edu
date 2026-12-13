@extends('layouts.admin')
@section('title', 'Student — '.$student->name)
@section('heading', 'Student Profile')
@section('content')
    <a href="{{ route('admin.students.index') }}" class="caption font-semibold text-primary underline">← All students</a>
    <div class="mt-4 grid gap-6 lg:grid-cols-3">
        <section class="card h-fit p-6">
            <h2 class="font-heading text-xl font-bold">{{ $student->name }}</h2>
            <dl class="mt-4 space-y-2 text-sm">
                <div><dt class="caption text-muted">Email</dt><dd>{{ $student->email }}
                    @if ($student->hasVerifiedEmail())<span class="chip bg-success/10 text-success">✓ verified</span>@else<span class="chip bg-accent/15 text-heading">not verified</span>@endif</dd></div>
                <div><dt class="caption text-muted">Phone / WhatsApp</dt><dd>{{ $student->phone ?: '—' }}</dd></div>
                <div><dt class="caption text-muted">Study</dt><dd>{{ $student->study_label ?: '—' }}</dd></div>
                <div><dt class="caption text-muted">Registered</dt><dd>{{ $student->created_at->format('d M Y') }}</dd></div>
            </dl>
            @if ($student->whatsapp_url)
                <a href="{{ $student->whatsapp_url }}" target="_blank" rel="noopener"
                   class="btn mt-5 block rounded-xl bg-success px-5 py-3 text-center text-white hover:brightness-95">WhatsApp Student</a>
            @endif
        </section>
        <section class="card p-6 lg:col-span-2">
            <h3 class="font-heading text-lg font-bold">Enrolments</h3>
            <div class="mt-3 space-y-2">
                @forelse ($enrolments as $enrolment)
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line py-2.5 last:border-0">
                        <span class="text-sm">
                            <a href="{{ route('admin.enrolments.show', $enrolment) }}" class="font-semibold text-heading hover:text-primary">{{ $enrolment->course?->title }}</a>
                            <span class="caption block text-muted">Requested {{ $enrolment->requested_at?->format('d M Y') }}</span>
                        </span>
                        <span class="chip {{ $enrolment->status_badge_classes }}">{{ $enrolment->status_label }}</span>
                    </div>
                @empty
                    <p class="text-sm text-muted">No enrolment requests yet.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection

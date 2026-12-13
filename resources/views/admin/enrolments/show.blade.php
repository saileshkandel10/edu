@extends('layouts.admin')
@section('title', 'Enrolment — '.$enrolment->user?->name)
@section('heading', 'Enrolment Review')
@section('content')
    <a href="{{ route('admin.enrolments.index') }}" class="caption font-semibold text-primary underline">← All enrolments</a>
    <div class="mt-4 grid gap-6 lg:grid-cols-3">
        <section class="card p-6 lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-heading text-xl font-bold">{{ $enrolment->course?->title }}</h2>
                    <p class="caption mt-1 text-muted">Requested {{ $enrolment->requested_at?->timezone('Asia/Kathmandu')->format('d M Y, h:i A') }} (NPT)
                        · {{ $enrolment->course?->price_label }}</p>
                </div>
                <span class="chip {{ $enrolment->status_badge_classes }}">{{ $enrolment->status_label }}</span>
            </div>

            @if ($enrolment->reviewed_at)
                <p class="mt-4 rounded-xl bg-canvas px-4 py-3 text-sm">
                    Reviewed {{ $enrolment->reviewed_at->timezone('Asia/Kathmandu')->format('d M Y') }}
                    @if ($enrolment->reviewer) by {{ $enrolment->reviewer->name }} @endif
                    @if ($enrolment->note) · Note: {{ $enrolment->note }} @endif
                </p>
            @endif

            @if ($enrolment->status === 'pending')
                <form method="POST" action="{{ route('admin.enrolments.review', $enrolment) }}" class="mt-6 space-y-4">
                    @csrf @method('PATCH')
                    <div><label class="label" for="note">Note for the student (optional)</label>
                        <textarea id="note" name="note" rows="3" class="input" placeholder="e.g. Please confirm your fee payment on WhatsApp to complete enrolment.">{{ old('note') }}</textarea></div>
                    <div class="flex flex-wrap gap-3">
                        <button type="submit" name="decision" value="approved"
                                class="btn rounded-xl bg-success px-5 py-3 text-white hover:brightness-95">Approve Enrolment</button>
                        <button type="submit" name="decision" value="rejected"
                                onclick="return confirm('Reject this enrolment request?')"
                                class="btn rounded-xl border border-red-300 px-5 py-3 text-red-700 hover:bg-red-50">Reject</button>
                    </div>
                    <p class="caption text-muted">The student sees the decision on their dashboard. Email is sent only if SMTP is configured. Confirm fees/payment on WhatsApp — no online payment yet.</p>
                </form>
            @endif

            <h3 class="mt-8 font-heading text-lg font-bold">All enrolments by this student</h3>
            <div class="mt-3 space-y-2">
                @forelse ($studentEnrolments as $item)
                    <div class="flex items-center justify-between gap-3 border-b border-line py-2 last:border-0">
                        <span class="text-sm font-medium">{{ $item->course?->title }}</span>
                        <span class="chip {{ $item->status_badge_classes }}">{{ $item->status_label }}</span>
                    </div>
                @empty
                    <p class="text-sm text-muted">None.</p>
                @endforelse
            </div>
        </section>

        <aside class="card h-fit p-6">
            <h3 class="font-heading text-lg font-bold">Student</h3>
            <dl class="mt-3 space-y-2 text-sm">
                <div><dt class="caption text-muted">Name</dt><dd class="font-semibold">{{ $enrolment->user?->name }}</dd></div>
                <div><dt class="caption text-muted">Email</dt><dd>{{ $enrolment->user?->email }}
                    @if ($enrolment->user?->hasVerifiedEmail())<span class="chip bg-success/10 text-success">✓ verified</span>@endif</dd></div>
                <div><dt class="caption text-muted">Phone / WhatsApp</dt><dd>{{ $enrolment->user?->phone ?: '—' }}</dd></div>
                <div><dt class="caption text-muted">Study</dt><dd>{{ $enrolment->user?->study_label ?: '—' }}</dd></div>
                <div><dt class="caption text-muted">Registered</dt><dd>{{ $enrolment->user?->created_at->format('d M Y') }}</dd></div>
            </dl>
            @if ($enrolment->user?->whatsapp_url)
                <a href="{{ $enrolment->user->whatsapp_url }}?text={{ urlencode('Namaste '.$enrolment->user->name.', this is Aarem Online Educational Academy about your enrolment in '.$enrolment->course?->title.'.') }}"
                   target="_blank" rel="noopener" class="btn mt-5 block rounded-xl bg-success px-5 py-3 text-center text-white hover:brightness-95">WhatsApp Student</a>
            @endif
            <a href="{{ route('admin.students.show', $enrolment->user) }}" class="btn mt-3 block rounded-xl border border-line px-5 py-3 text-center text-heading hover:border-primary hover:text-primary">View Student Profile</a>
        </aside>
    </div>
@endsection

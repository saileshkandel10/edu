@extends('layouts.admin')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('content')
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-8">
        @foreach ($counts as $card)
            <a href="{{ route($card['route']) }}" class="card card-hover block p-5">
                <p class="text-2xl" aria-hidden="true">{{ $card['icon'] }}</p>
                <p class="mt-2 font-heading text-3xl font-extrabold">{{ $card['value'] }}</p>
                <p class="caption text-muted">{{ $card['label'] }}</p>
            </a>
        @endforeach
    </div>

    @isset($revenue)
        <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <a href="{{ route('admin.orders.index', ['status' => 'paid']) }}" class="card card-hover block p-5">
                <p class="caption text-muted">Revenue today</p>
                <p class="mt-1 font-heading text-2xl font-extrabold">NPR {{ number_format($revenue['today']) }}</p>
            </a>
            <a href="{{ route('admin.orders.index', ['status' => 'paid']) }}" class="card card-hover block p-5">
                <p class="caption text-muted">Revenue this month</p>
                <p class="mt-1 font-heading text-2xl font-extrabold">NPR {{ number_format($revenue['month']) }}</p>
            </a>
            <a href="{{ route('admin.orders.index', ['status' => 'paid']) }}" class="card card-hover block p-5">
                <p class="caption text-muted">Total revenue (paid)</p>
                <p class="mt-1 font-heading text-2xl font-extrabold">NPR {{ number_format($revenue['total']) }}</p>
            </a>
            <a href="{{ route('admin.orders.index', ['status' => 'pending_verification']) }}" class="card card-hover block p-5">
                <p class="caption text-muted">Receipts to verify</p>
                <p class="mt-1 font-heading text-2xl font-extrabold">{{ $revenue['pendingVerification'] }}</p>
            </a>
        </div>
    @endisset

    <section class="card mt-6 p-6">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-heading text-lg font-bold">Pending Enrolments</h2>
            <a href="{{ route('admin.enrolments.index', ['status' => 'pending']) }}" class="caption font-semibold text-primary underline">Review all</a>
        </div>
        @forelse ($pendingEnrolments as $enrolment)
            <a href="{{ route('admin.enrolments.show', $enrolment) }}" class="flex items-start justify-between gap-3 border-b border-line py-3 last:border-0">
                <span>
                    <span class="block text-sm font-semibold">{{ $enrolment->user?->name }} — {{ $enrolment->course?->title }}</span>
                    <span class="caption text-muted">{{ $enrolment->user?->program?->name }}{{ $enrolment->user?->semester_number ? ' · '.\App\Models\Semester::ordinalName($enrolment->user->semester_number) : '' }} · {{ $enrolment->requested_at?->diffForHumans() }}</span>
                </span>
                <span class="chip bg-accent/20 text-navy">Pending</span>
            </a>
        @empty
            <p class="text-sm text-muted">No pending enrolment requests.</p>
        @endforelse
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-heading text-lg font-bold">Recent Enquiries</h2>
                <a href="{{ route('admin.enquiries.index') }}" class="caption font-semibold text-primary underline">View all</a>
            </div>
            @forelse ($recentEnquiries as $enquiry)
                <a href="{{ route('admin.enquiries.show', $enquiry) }}" class="flex items-start justify-between gap-3 border-b border-line py-3 last:border-0">
                    <span>
                        <span class="block text-sm font-semibold">{{ $enquiry->name }}</span>
                        <span class="caption text-muted">{{ $enquiry->subject ?: ucfirst($enquiry->type) }} · {{ $enquiry->created_at->diffForHumans() }}</span>
                    </span>
                    <span class="chip {{ $enquiry->status === 'new' ? 'bg-accent/20 text-navy' : 'bg-canvas text-muted' }}">{{ ucfirst($enquiry->status) }}</span>
                </a>
            @empty
                <p class="text-sm text-muted">No enquiries yet.</p>
            @endforelse
        </section>

        <section class="card p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-heading text-lg font-bold">Upcoming Live Classes</h2>
                <a href="{{ route('admin.live-classes.index') }}" class="caption font-semibold text-primary underline">Manage</a>
            </div>
            @forelse ($upcomingClasses as $class)
                <div class="flex items-start justify-between gap-3 border-b border-line py-3 last:border-0">
                    <span>
                        <span class="block text-sm font-semibold">{{ $class->title }}</span>
                        <span class="caption text-muted">{{ $class->topic ?: 'Topic to be announced' }}</span>
                    </span>
                    <span class="chip {{ $class->starts_at ? 'bg-primary/10 text-primary' : 'bg-accent/20 text-navy' }}">{{ $class->schedule_label }}</span>
                </div>
            @empty
                <p class="text-sm text-muted">No live classes scheduled yet.</p>
            @endforelse
        </section>
    </div>

    <div class="card mt-6 border-accent/50 bg-accent/10 p-5">
        <p class="text-sm"><strong>Note:</strong> content edited here drives the public website.
        Fees, live-class timetable, email and teacher photo/qualifications are still
        unpublished placeholders. Meeting links entered here are private and never shown publicly.</p>
    </div>
@endsection

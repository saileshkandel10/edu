@extends('layouts.app')
@section('title', 'Live Classes — Aarem')
@section('content')
<section class="section !py-10">
    <div class="wrap">
        <h1 class="h-section">Live Classes</h1>
        <p class="lead mt-2 text-muted">Your timetable in Nepal time (NPT) for your enrolled courses and program.
            Joining opens 15 minutes before class — the meeting link is only shared with enrolled students at join time.</p>

        @if (session('error'))
            <div class="mt-5 rounded-2xl border border-red-300 bg-red-50 px-5 py-4 text-[15px] font-semibold text-red-700" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @php $any = collect($groups)->flatten(1)->isNotEmpty(); @endphp
        @if (! $any)
            <div class="card mt-8 p-8 text-center">
                <p class="text-[15px] text-muted">No live classes for your courses yet — schedule to be announced.
                    The academy confirms class times on WhatsApp.</p>
                <a href="{{ route('courses.index') }}" class="btn mt-4 inline-block rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Browse Courses</a>
            </div>
        @endif

        @foreach ($groups as $label => $classes)
            @if ($classes->isNotEmpty())
                <section class="mt-8">
                    <h2 class="h-sub">{{ $label }}</h2>
                    <div class="mt-4 space-y-3">
                        @foreach ($classes as $class)
                            <x-live-class-row :class="$class" />
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach
    </div>
</section>
@endsection

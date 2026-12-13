@extends('layouts.admin')
@section('title', 'Live Class Timetable')
@section('heading', 'Live Class Timetable — Next 7 Days (NPT)')
@section('content')
<div class="mb-5 flex flex-wrap items-center gap-3">
    <p class="caption text-muted">Students join from 15 minutes before start. Meeting links are never public.</p>
    <a href="{{ route('admin.live-classes.create') }}" class="btn ml-auto rounded-xl bg-primary px-4 py-2.5 text-white hover:bg-primary-dark">+ New Live Class</a>
    <a href="{{ route('admin.live-classes.index') }}" class="btn rounded-xl border border-line bg-white px-4 py-2.5 text-heading hover:border-primary hover:text-primary">All Live Classes</a>
</div>

@if (session('error'))
    <div class="mb-5 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" role="alert">{{ session('error') }}</div>
@endif

@forelse ($days as $day => $classes)
    <section class="card mb-5 p-5">
        <h2 class="h-card">{{ $day }}</h2>
        <div class="mt-3 space-y-3">
            @foreach ($classes as $class)
                @include('admin.live-classes._row', ['class' => $class])
            @endforeach
        </div>
    </section>
@empty
    <div class="card p-6 text-center text-muted">No dated live classes in the next 7 days.</div>
@endforelse

@if ($tba->isNotEmpty())
    <section class="card p-5">
        <h2 class="h-card">Schedule to be announced</h2>
        <div class="mt-3 space-y-3">
            @foreach ($tba as $class)
                @include('admin.live-classes._row', ['class' => $class])
            @endforeach
        </div>
    </section>
@endif
@endsection

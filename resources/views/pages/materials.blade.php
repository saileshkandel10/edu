@extends('layouts.app')
@section('title', 'Free Study Materials — Aarem')
@section('meta_description', 'Study material, old question solutions, course books and free recorded lectures for Class 8–12 (SEE & +2), BBA, BBM, BIM, BBS, MBA and MBS students in Nepal.')
@section('content')
<x-page-hero eyebrow="Study Materials" title="Study Resources to Help You Learn Smart"
    desc="Study material, \"Old is Gold\" question solutions, course book support and free recorded lectures for Class 8–12 (SEE & +2), Bachelor and Master students." />
<section class="section !pt-10">
    <div class="wrap">
        <form method="get" action="{{ route('materials') }}" class="card grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-5" role="search">
            <div>
                <label class="label" for="m-program">Program</label>
                <select id="m-program" name="program" class="input">
                    <option value="">All programs</option>
                    @foreach ($programs as $program)
                        <option value="{{ $program->slug }}" @selected(($filters['program'] ?? '') === $program->slug)>{{ $program->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="m-semester">Semester</label>
                <select id="m-semester" name="semester" class="input">
                    <option value="">All semesters</option>
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester->slug }}" @selected(($filters['semester'] ?? '') === $semester->slug)>{{ $semester->academicLevel?->name }} · {{ $semester->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="m-subject">Subject</label>
                <select id="m-subject" name="subject" class="input">
                    <option value="">All subjects</option>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->slug }}" @selected(($filters['subject'] ?? '') === $subject->slug)>{{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="m-category">Type</label>
                <select id="m-category" name="category" class="input">
                    <option value="">All types</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ ucfirst(str_replace('-', ' ', $category)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Apply Filters</button>
                <a href="{{ route('materials') }}" class="btn rounded-xl border border-line bg-white px-5 py-3 text-heading">Clear</a>
            </div>
        </form>

        @if ($materials->isNotEmpty())
            <div class="mt-8 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($materials as $material)<x-material-card :material="$material" />@endforeach
            </div>
            {{ $materials->links() }}
        @else
            <div class="mt-8">
                <x-empty-state title="No study materials match these filters" desc="Try a different program or subject, or send an enquiry and we will share available resources.">
                    <button type="button" class="btn mt-5 rounded-xl bg-primary px-5 py-3 text-white"
                            @click="$dispatch('open-enquiry', { title: 'Study Materials Enquiry', type: 'general', subject: 'Study materials enquiry' })">Request Materials</button>
                </x-empty-state>
            </div>
        @endif
        <p class="caption mx-auto mt-8 max-w-2xl text-center text-muted">
            Free materials download directly. Materials without a file yet can be requested by enquiry or WhatsApp.
        </p>
    </div>
</section>
@endsection

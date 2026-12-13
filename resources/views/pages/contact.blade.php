@extends('layouts.app')
@section('title', 'Contact Us — Aarem')
@section('meta_description', 'Contact Aarem Online Educational Academy about Class 8–12 (SEE & +2), BBA, BBM, BIM, MBA and MBS online tuition in Nepal. Send an enquiry or message us on WhatsApp at 9843543297.')
@section('content')
<x-page-hero eyebrow="Contact" title="Contact Aarem"
    desc="Questions about programs, courses or enrolment? Send an enquiry or message us on WhatsApp." />
<section class="section !pt-10">
    <div class="wrap grid gap-10 lg:grid-cols-5">
        <div class="space-y-4 lg:col-span-2">
            <div class="card p-5">
                <p class="caption font-semibold uppercase tracking-wide text-muted">Phone</p>
                <p class="mt-1 font-semibold text-heading">{{ $settings['contact_phone'] }}</p>
            </div>
            <div class="card p-5">
                <p class="caption font-semibold uppercase tracking-wide text-muted">WhatsApp</p>
                <p class="mt-1 font-semibold text-heading">
                    <a class="text-primary hover:underline" href="{{ \App\Support\Site::whatsappUrl('Namaste Aarem Online Educational Academy, I want to enquire about a course.') }}" target="_blank" rel="noopener">Chat with us on WhatsApp</a>
                </p>
            </div>
            <div class="card p-5">
                <p class="caption font-semibold uppercase tracking-wide text-muted">Email</p>
                <p class="mt-1 font-semibold text-heading">{{ $settings['contact_email'] }}</p>
            </div>
            <div class="card p-5">
                <p class="caption font-semibold uppercase tracking-wide text-muted">Location</p>
                <p class="mt-1 font-semibold text-heading">{{ $settings['contact_location'] }}</p>
            </div>
        </div>
        <form class="card h-fit p-6 lg:col-span-3" method="POST" action="{{ route('enquiries.store') }}">
            @csrf
            <input type="hidden" name="source" value="contact-page">
            <input type="hidden" name="type" value="contact">
            <input type="hidden" name="subject" value="Contact enquiry">
            {{-- Honeypot: hidden from people, filled by bots --}}
            <div class="hidden" aria-hidden="true">
                <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            </div>
            <h2 class="h-card">Send an Enquiry</h2>
            <p class="caption mt-1 text-muted">We usually reply on phone or WhatsApp. You can also message us on WhatsApp directly.</p>
            @if ($errors->any() && old('source') === 'contact-page')
                <div class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-[15px] font-medium text-red-700" role="alert">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="c-name">Full name</label>
                    <input id="c-name" name="name" class="input" required autocomplete="name" placeholder="Your name" value="{{ old('source') === 'contact-page' ? old('name') : '' }}"></div>
                <div><label class="label" for="c-phone">Phone / WhatsApp</label>
                    <input id="c-phone" name="phone" class="input" required autocomplete="tel" placeholder="98XXXXXXXX" value="{{ old('source') === 'contact-page' ? old('phone') : '' }}"></div>
                <div><label class="label" for="c-email">Email (optional)</label>
                    <input id="c-email" name="email" type="email" class="input" autocomplete="email" placeholder="you@example.com" value="{{ old('source') === 'contact-page' ? old('email') : '' }}"></div>
                <div><label class="label" for="c-program">Program</label>
                    <select id="c-program" name="program_label" class="input">
                        <option value="">Select program</option>
                        @foreach ($navPrograms as $program)
                            <option value="{{ $program->name }}" @selected(old('source') === 'contact-page' && old('program_label') === $program->name)>{{ $program->name }} ({{ $program->academicLevel?->name }})</option>
                        @endforeach
                    </select></div>
                <div><label class="label" for="c-semester">Semester (Bachelor/Master only)</label>
                    <select id="c-semester" name="semester_label" class="input">
                        <option value="">Select semester (if applicable)</option>
                        @foreach ($navSemesters as $semester)
                            <option value="{{ $semester->name }}" @selected(old('source') === 'contact-page' && old('semester_label') === $semester->name)>{{ $semester->academicLevel?->name }} · {{ $semester->name }}</option>
                        @endforeach
                    </select></div>
            </div>
            <div class="mt-4"><label class="label" for="c-msg">Message</label>
                <textarea id="c-msg" name="message" class="input" rows="4" required placeholder="How can we help?">{{ old('source') === 'contact-page' ? old('message') : '' }}</textarea></div>
            <button type="submit" class="btn mt-5 w-full rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark sm:w-auto">Send Enquiry</button>
        </form>
    </div>
</section>
@endsection

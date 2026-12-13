{{-- Batch 3: real enquiry form. Posts to the enquiries table (admin inbox).
     Open with: $dispatch('open-enquiry', { title, type, courseId, liveClassId, subject }) --}}
<div x-data="{
        open: {{ $errors->any() && old('source') === 'enquiry-modal' ? 'true' : 'false' }},
        title: @js(old('subject') ?: 'Course Enquiry'),
        type: @js(old('type') ?: 'general'),
        courseId: @js(old('course_id')),
        liveClassId: @js(old('live_class_id')),
        subject: @js(old('subject') ?: ''),
     }"
     @open-enquiry.window="open = true; title = $event.detail?.title || 'Course Enquiry';
        type = $event.detail?.type || 'general';
        courseId = $event.detail?.courseId || '';
        liveClassId = $event.detail?.liveClassId || '';
        subject = $event.detail?.subject || $event.detail?.title || ''"
     @keydown.escape.window="open = false">
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-navy/60 p-0 sm:items-center sm:p-6"
         role="dialog" aria-modal="true" aria-labelledby="enquiry-title">
        <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-3xl bg-white p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:rounded-3xl sm:p-6" @click.outside="open = false">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="enquiry-title" class="h-card" x-text="title"></h2>
                    <p class="caption mt-1 text-muted">Send your enquiry and our team will contact you. You can also message us on WhatsApp.</p>
                </div>
                <button type="button" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-line" @click="open = false" aria-label="Close">✕</button>
            </div>
            <form class="mt-5 space-y-4" method="POST" action="{{ route('enquiries.store') }}">
                @csrf
                <input type="hidden" name="source" value="enquiry-modal">
                <input type="hidden" name="type" :value="type">
                <input type="hidden" name="course_id" :value="courseId">
                <input type="hidden" name="live_class_id" :value="liveClassId">
                <input type="hidden" name="subject" :value="subject">
                {{-- Honeypot: hidden from people, filled by bots --}}
                <div class="hidden" aria-hidden="true">
                    <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>
                @if ($errors->any() && old('source') === 'enquiry-modal')
                    <div class="rounded-xl bg-red-50 px-4 py-3 text-[15px] font-medium text-red-700" role="alert">
                        <ul class="list-inside list-disc">
                            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif
                <div>
                    <label class="label" for="enq-name">Full name</label>
                    <input id="enq-name" name="name" class="input" required autocomplete="name" placeholder="Your name" value="{{ old('source') === 'enquiry-modal' ? old('name') : '' }}">
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="enq-phone">Phone / WhatsApp</label>
                        <input id="enq-phone" name="phone" class="input" required autocomplete="tel" placeholder="98XXXXXXXX" value="{{ old('source') === 'enquiry-modal' ? old('phone') : '' }}">
                    </div>
                    <div>
                        <label class="label" for="enq-program">Program</label>
                        <select id="enq-program" name="program_label" class="input">
                            <option value="">Select program</option>
                            @foreach ($navPrograms as $program)
                                <option value="{{ $program->name }}" @selected(old('source') === 'enquiry-modal' && old('program_label') === $program->name)>{{ $program->name }} ({{ $program->academicLevel?->name }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="label" for="enq-semester">Semester (Bachelor/Master only)</label>
                    <select id="enq-semester" name="semester_label" class="input">
                        <option value="">Select semester (if applicable)</option>
                        @foreach ($navSemesters as $semester)
                            <option value="{{ $semester->name }}" @selected(old('source') === 'enquiry-modal' && old('semester_label') === $semester->name)>{{ $semester->academicLevel?->name }} · {{ $semester->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="enq-email">Email (optional)</label>
                    <input id="enq-email" name="email" type="email" class="input" autocomplete="email" placeholder="you@example.com" value="{{ old('source') === 'enquiry-modal' ? old('email') : '' }}">
                </div>
                <div>
                    <label class="label" for="enq-message">Message</label>
                    <textarea id="enq-message" name="message" class="input" rows="3" placeholder="Which course or program are you interested in?">{{ old('source') === 'enquiry-modal' ? old('message') : '' }}</textarea>
                </div>
                <button type="submit" class="btn w-full rounded-xl bg-primary px-5 py-3 text-white hover:bg-primary-dark">Send Enquiry</button>
                <a :href="'https://wa.me/{{ \App\Support\Site::whatsappNumber() }}?text=' + encodeURIComponent('Namaste Aarem Online Educational Academy, I want to enquire about: ' + (subject || title))"
                   target="_blank" rel="noopener"
                   class="btn block w-full rounded-xl border border-line bg-white px-5 py-3 text-center text-heading hover:border-primary hover:text-primary">
                    Enquire on WhatsApp instead
                </a>
            </form>
        </div>
    </div>
</div>

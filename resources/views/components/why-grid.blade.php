{{-- Static marketing copy (not database content). --}}
<div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
    @foreach ([
        ['🧑‍🏫', 'Expert Lecturer', 'Learn Finance, Accounting and Management from lecturer Ram Khadka — "Your Success is My Mission."'],
        ['🧭', 'Concept-Based Teaching', 'Clear concepts, practical examples and numerical problem-solving, not rote learning.'],
        ['🔴', 'Live Classes Till Board Exam', 'Online tuition classes continue until your board examination.'],
        ['▶️', 'Recorded Lectures', 'Free recorded lecture series on our YouTube channel to revise anytime.'],
        ['📚', 'Study Material & Old Questions', 'Study material, course book support and "Old is Gold" questions with solutions.'],
        ['🎓', 'Class 8 to Master', 'Class 8–12 (SEE & +2) plus BBA, BBM, BIM, BBS, MBA and MBS students of TU, PU and Pokhara University.'],
    ] as [$icon, $title, $desc])
        <div class="card card-hover p-6">
            <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 text-2xl" aria-hidden="true">{{ $icon }}</span>
            <h3 class="h-card mt-4">{{ $title }}</h3>
            <p class="mt-2 text-[15px] text-muted">{{ $desc }}</p>
        </div>
    @endforeach
</div>

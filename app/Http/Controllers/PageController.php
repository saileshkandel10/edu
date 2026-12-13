<?php

namespace App\Http\Controllers;

use App\Models\AcademicLevel;
use App\Models\Article;
use App\Models\Course;
use App\Models\Faq;
use App\Models\LiveClass;
use App\Models\Program;
use App\Models\Semester;
use App\Models\StudyMaterial;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Testimonial;
use App\Support\Site;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Public pages. All content comes from the database (managed in the
 * custom Blade admin); only published/active records are shown.
 * Structure (pivot 2026-12-13): Bachelor/Master degree levels,
 * programs (BBA/BBM/BIM/BBS/MBA/MBS) and semesters — no school
 * structure. Lesson video URLs, lesson notes and live-class meeting
 * links are private and never selected for public pages.
 */
class PageController extends Controller
{
    /** Relations every course card needs. */
    private const COURSE_CARD_RELATIONS = [
        'academicLevel:id,slug,name',
        'semester:id,name,semester_number',
        'programs:id,slug,name,academic_level_id',
        'subject:id,name,slug',
        'teachers:id,name',
    ];

    public function home(): View
    {
        $levels = AcademicLevel::published()->orderBy('sort_order')->orderBy('id')->get();
        $levelSlugById = $levels->pluck('slug', 'id');

        $subjects = Subject::published()
            ->with('programs:id,academic_level_id')
            ->orderBy('sort_order')->orderBy('id')->get()
            ->each(function (Subject $subject) use ($levelSlugById) {
                $subject->level_slugs = $subject->programs
                    ->map(fn ($program) => $levelSlugById[$program->academic_level_id] ?? null)
                    ->filter()->unique()->values()->all();
            });

        $courses = Course::published()->where('featured', true)
            ->with(self::COURSE_CARD_RELATIONS)
            ->orderBy('sort_order')->orderBy('id')->take(8)->get()
            ->each(function (Course $course) use ($levelSlugById) {
                // A course may serve both levels (academic_level_id null);
                // derive its level slugs from its programs for filtering.
                $slugs = $course->programs
                    ->map(fn ($program) => $levelSlugById[$program->academic_level_id] ?? null)
                    ->filter()->unique()->values();
                if ($course->academicLevel) {
                    $slugs = $slugs->push($course->academicLevel->slug)->unique()->values();
                }
                $course->level_slugs = $slugs->all();
            });

        $liveClassRelations = [
            'course:id,title,slug,thumbnail,type',
            'teacher:id,name,slug',
            'program:id,name,slug',
            'semester:id,name,semester_number',
            'subject:id,name',
        ];

        return view('pages.home', [
            'settings' => Site::settings(),
            'levels' => $levels,
            'programs' => Program::published()->with('academicLevel:id,slug,name')
                ->orderBy('sort_order')->orderBy('id')->get(),
            'subjects' => $subjects,
            'courses' => $courses,
            'featuredClasses' => LiveClass::upcoming()->where('featured', true)
                ->with($liveClassRelations)->upcomingOrder()->take(4)->get(),
            'upcomingClasses' => LiveClass::upcoming()->where('featured', false)
                ->with($liveClassRelations)->upcomingOrder()->take(4)->get(),
            'teacher' => Teacher::published()->orderByDesc('featured')
                ->orderBy('sort_order')->orderBy('id')->first(),
            'materials' => StudyMaterial::published()->where('featured', true)
                ->with(['program:id,name', 'semester:id,name', 'subject:id,name'])
                ->orderBy('sort_order')->orderBy('id')->take(4)->get(),
            'testimonials' => Testimonial::published()->where('featured', true)
                ->orderBy('sort_order')->orderBy('id')->take(3)->get(),
            'articles' => Article::published()
                ->orderByRaw('published_at IS NULL')->orderByDesc('published_at')
                ->orderByDesc('id')->take(3)->get(),
            'faqs' => Faq::published()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function courses(Request $request): View
    {
        $filters = [
            'level' => $request->query('level'),
            // `stream`/`class` are pre-pivot parameter names, accepted as
            // aliases so old shared links keep working where possible.
            'program' => $request->query('program', $request->query('stream')),
            'semester' => $request->query('semester'),
            'subject' => $request->query('subject'),
            'type' => $request->query('type') ? strtolower((string) $request->query('type')) : null,
            'q' => trim((string) $request->query('q', '')),
            'sort' => $request->query('sort', 'newest'),
        ];

        $query = Course::published()->with(self::COURSE_CARD_RELATIONS);

        if ($filters['level']) {
            // Match the course's own level or any of its programs' levels
            // (cross-level courses have academic_level_id null).
            $query->where(fn (Builder $q) => $q
                ->whereHas('academicLevel', fn (Builder $l) => $l->where('slug', $filters['level']))
                ->orWhereHas('programs.academicLevel', fn (Builder $l) => $l->where('slug', $filters['level'])));
        }
        if ($filters['program']) {
            $query->whereHas('programs', fn (Builder $q) => $q->where('slug', $filters['program']));
        }
        if ($filters['semester']) {
            $semester = $filters['semester'];
            $query->whereHas('semester', fn (Builder $q) => $q->where(
                is_numeric($semester) ? 'semester_number' : 'slug', $semester
            ));
        }
        if ($filters['subject']) {
            // Accept subject slug (current links) or name (older links).
            $query->whereHas('subject', fn (Builder $q) => $q
                ->where('slug', $filters['subject'])->orWhere('name', $filters['subject']));
        }
        if (in_array($filters['type'], ['live', 'recorded', 'both'], true)) {
            $query->where('type', $filters['type']);
        }
        if ($filters['q'] !== '') {
            $term = '%'.$filters['q'].'%';
            $query->where(fn (Builder $q) => $q
                ->where('title', 'like', $term)
                ->orWhereHas('subject', fn (Builder $s) => $s->where('name', 'like', $term))
                ->orWhereHas('programs', fn (Builder $s) => $s->where('name', 'like', $term)));
        }

        match ($filters['sort']) {
            'price_asc' => $query->orderByRaw('COALESCE(discount_price, price) IS NULL')
                ->orderByRaw('COALESCE(discount_price, price) ASC')->orderBy('id'),
            'price_desc' => $query->orderByRaw('COALESCE(discount_price, price) IS NULL')
                ->orderByRaw('COALESCE(discount_price, price) DESC')->orderBy('id'),
            'title' => $query->orderBy('title')->orderBy('id'),
            default => $query->latest('created_at')->latest('id'),
        };

        return view('pages.courses', [
            'courses' => $query->paginate(12)->withQueryString(),
            'levels' => AcademicLevel::published()->orderBy('sort_order')->get(),
            'programs' => Program::published()->with('academicLevel:id,slug,name')
                ->orderBy('sort_order')->get(),
            'semesters' => Semester::published()->with('academicLevel:id,slug,name')
                ->orderBy('sort_order')->get(),
            'subjects' => Subject::published()->orderBy('sort_order')->get(),
            'filters' => $filters,
        ]);
    }

    public function course(string $slug): View
    {
        $course = Course::published()->where('slug', $slug)
            ->with([
                'academicLevel:id,slug,name,range_label',
                'semester:id,name,semester_number',
                'programs:id,slug,name,academic_level_id',
                'subject:id,name,slug',
                'teachers' => fn ($q) => $q->published()->orderBy('sort_order'),
                // Chapter/lesson outline: titles only. video_url and
                // notes_path are deliberately never selected publicly.
                'chapters' => fn ($q) => $q->published()->orderBy('sort_order')->orderBy('id')
                    ->with(['lessons' => fn ($l) => $l->published()
                        ->select('id', 'chapter_id', 'title', 'description', 'duration_minutes', 'is_free_preview', 'sort_order', 'status')
                        ->orderBy('sort_order')->orderBy('id')]),
                'liveClasses' => fn ($q) => $q->upcoming()
                    ->select('id', 'course_id', 'teacher_id', 'program_id', 'semester_id', 'subject_id', 'title', 'topic', 'starts_at', 'duration_minutes', 'featured', 'status', 'sort_order')
                    ->with(['teacher:id,name', 'program:id,name', 'semester:id,name,semester_number', 'subject:id,name'])
                    ->upcomingOrder(),
            ])
            ->firstOrFail();

        $programIds = $course->programs->pluck('id');
        $related = Course::published()->where('id', '!=', $course->id)
            ->where(fn (Builder $q) => $q
                ->when($course->subject_id, fn (Builder $s) => $s->orWhere('subject_id', $course->subject_id))
                ->when($programIds->isNotEmpty(), fn (Builder $s) => $s->orWhereHas(
                    'programs', fn (Builder $p) => $p->whereIn('programs.id', $programIds)
                ))
                ->when($course->academic_level_id, fn (Builder $s) => $s->orWhere('academic_level_id', $course->academic_level_id)))
            ->with(self::COURSE_CARD_RELATIONS)
            ->orderByDesc('featured')->orderBy('sort_order')->take(4)->get();

        return view('pages.course', compact('course', 'related'));
    }

    /** Degree level page: /levels/bachelor, /levels/master */
    public function level(string $level): View
    {
        $item = AcademicLevel::published()->where('slug', $level)->firstOrFail();

        return view('pages.level', [
            'level' => $item,
            'programs' => Program::published()->where('academic_level_id', $item->id)
                ->with('academicLevel:id,slug,name')
                ->orderBy('sort_order')->get(),
            'courses' => Course::published()
                ->where(fn (Builder $q) => $q
                    ->where('academic_level_id', $item->id)
                    ->orWhereHas('programs', fn (Builder $p) => $p->where('academic_level_id', $item->id)))
                ->with(self::COURSE_CARD_RELATIONS)
                ->orderByDesc('featured')->orderBy('sort_order')->take(8)->get(),
            'subjects' => Subject::published()
                ->whereHas('programs', fn (Builder $q) => $q->where('academic_level_id', $item->id))
                ->orderBy('sort_order')->get(),
        ]);
    }

    /** Program page: /programs/bba, /programs/mbs, ... */
    public function program(string $program): View
    {
        $item = Program::published()->where('slug', $program)
            ->with('academicLevel:id,slug,name,range_label')
            ->firstOrFail();

        return view('pages.program', [
            'program' => $item,
            'courses' => Course::published()
                ->whereHas('programs', fn (Builder $q) => $q->where('programs.id', $item->id))
                ->with(self::COURSE_CARD_RELATIONS)
                ->orderByDesc('featured')->orderBy('sort_order')->take(8)->get(),
            'subjects' => $item->subjects()->published()->orderBy('subjects.sort_order')->get(),
            'semesters' => $item->academic_level_id
                ? Semester::published()->where('academic_level_id', $item->academic_level_id)
                    ->orderBy('semester_number')->get()
                : collect(),
            'otherPrograms' => Program::published()->where('id', '!=', $item->id)
                ->with('academicLevel:id,slug,name')
                ->orderBy('sort_order')->get(),
        ]);
    }

    /**
     * Pre-pivot URL redirects (301): /classes/{level} and
     * /streams/{stream} no longer exist. Bachelor/Master and program
     * slugs go to their new pages; old school slugs go to the catalogue.
     */
    public function legacyLevel(string $level): RedirectResponse
    {
        if (AcademicLevel::published()->where('slug', $level)->exists()) {
            return redirect()->route('levels.show', $level, 301);
        }

        return redirect()->route('courses.index', [], 301);
    }

    public function legacyStream(string $stream): RedirectResponse
    {
        if (Program::published()->where('slug', $stream)->exists()) {
            return redirect()->route('programs.show', $stream, 301);
        }

        return redirect()->route('courses.index', [], 301);
    }

    public function teachers(): View
    {
        return view('pages.teachers', [
            'teachers' => Teacher::published()->orderByDesc('featured')
                ->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function teacher(string $slug): View
    {
        $teacher = Teacher::published()->where('slug', $slug)
            ->with(['courses' => fn ($q) => $q->published()
                ->with(self::COURSE_CARD_RELATIONS)
                ->orderBy('courses.sort_order')])
            ->firstOrFail();

        return view('pages.teacher', compact('teacher'));
    }

    public function materials(Request $request): View
    {
        $filters = [
            'program' => $request->query('program'),
            'semester' => $request->query('semester'),
            'subject' => $request->query('subject'),
            'category' => $request->query('category'),
        ];

        $query = StudyMaterial::published()
            ->with(['academicLevel:id,name,range_label', 'program:id,name,slug', 'semester:id,name,semester_number', 'subject:id,name,slug']);

        if ($filters['program']) {
            $query->whereHas('program', fn (Builder $q) => $q->where('slug', $filters['program']));
        }
        if ($filters['semester']) {
            $semester = $filters['semester'];
            $query->whereHas('semester', fn (Builder $q) => $q->where(
                is_numeric($semester) ? 'semester_number' : 'slug', $semester
            ));
        }
        if ($filters['subject']) {
            $query->whereHas('subject', fn (Builder $q) => $q
                ->where('slug', $filters['subject'])->orWhere('name', $filters['subject']));
        }
        if ($filters['category']) {
            $query->where('category', $filters['category']);
        }

        return view('pages.materials', [
            'materials' => $query->orderByDesc('featured')->orderBy('sort_order')
                ->paginate(12)->withQueryString(),
            'programs' => Program::published()->orderBy('sort_order')->get(),
            'semesters' => Semester::published()->with('academicLevel:id,slug,name')
                ->orderBy('sort_order')->get(),
            'subjects' => Subject::published()->orderBy('sort_order')->get(),
            'categories' => StudyMaterial::published()->distinct()->pluck('category'),
            'filters' => $filters,
        ]);
    }

    /** Free public download; gated/missing files never produce a broken link. */
    public function materialDownload(string $slug): StreamedResponse|RedirectResponse
    {
        $material = StudyMaterial::published()->where('slug', $slug)->firstOrFail();

        if (! $material->is_downloadable) {
            return redirect()->route('materials')
                ->with('error', 'This material is available on enquiry. Please send us a message and we will share it.');
        }

        if (filled($material->file_path) && Storage::disk('public')->exists($material->file_path)) {
            $material->increment('downloads');

            return Storage::disk('public')->download($material->file_path);
        }

        if (filled($material->external_url)) {
            $material->increment('downloads');

            return redirect()->away($material->external_url);
        }

        return redirect()->route('materials')
            ->with('error', 'This file is not available yet. Please send an enquiry and we will share it.');
    }

    public function blog(): View
    {
        return view('pages.blog', [
            'articles' => Article::published()
                ->orderByRaw('published_at IS NULL')->orderByDesc('published_at')
                ->orderByDesc('id')->paginate(9)->withQueryString(),
        ]);
    }

    public function article(string $slug): View
    {
        $article = Article::published()->where('slug', $slug)->firstOrFail();

        $related = Article::published()->where('id', '!=', $article->id)
            ->orderByRaw('published_at IS NULL')->orderByDesc('published_at')
            ->take(3)->get();

        return view('pages.article', compact('article', 'related'));
    }

    public function about(): View
    {
        return view('pages.about', [
            'levels' => AcademicLevel::published()->orderBy('sort_order')->get(),
            'programs' => Program::published()->with('academicLevel:id,slug,name')
                ->orderBy('sort_order')->get(),
        ]);
    }

    public function contact(): View
    {
        return view('pages.contact', ['settings' => Site::settings()]);
    }

    public function faq(): View
    {
        return view('pages.faq', [
            'faqs' => Faq::published()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function login(): View
    {
        return view('pages.login');
    }

    public function register(): View
    {
        return view('pages.register', [
            'programs' => Program::published()->with('academicLevel:id,slug,name')
                ->orderBy('sort_order')->get(),
        ]);
    }

    public function privacy(): View
    {
        return view('pages.legal', ['title' => 'Privacy Policy']);
    }

    public function terms(): View
    {
        return view('pages.legal', ['title' => 'Terms and Conditions']);
    }

    public function sitemap()
    {
        $urls = ['/', '/courses', '/teachers', '/study-materials', '/blog', '/about', '/contact', '/faq'];

        foreach (AcademicLevel::published()->pluck('slug') as $slug) {
            $urls[] = '/levels/'.$slug;
        }
        foreach (Program::published()->pluck('slug') as $slug) {
            $urls[] = '/programs/'.$slug;
        }
        foreach (Course::published()->pluck('slug') as $slug) {
            $urls[] = '/courses/'.$slug;
        }
        foreach (Teacher::published()->pluck('slug') as $slug) {
            $urls[] = '/teachers/'.$slug;
        }
        foreach (Article::published()->pluck('slug') as $slug) {
            $urls[] = '/blog/'.$slug;
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.e(url($u)).'</loc></url>'."\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}

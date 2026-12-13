<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Batch 6 — per-course curriculum manager: chapters/lessons grouped,
 * up/down reorder, bulk lesson create, student progress per course.
 */
class CurriculumController extends Controller
{
    public function index(): View
    {
        $courses = Course::withCount(['chapters', 'lessons', 'enrolments'])
            ->orderBy('sort_order')->orderBy('id')->get();

        return view('admin.curriculum.index', compact('courses'));
    }

    public function show(Course $course): View
    {
        $course->load(['chapters' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')
            ->with(['lessons' => fn ($l) => $l->orderBy('sort_order')->orderBy('id')])]);

        return view('admin.curriculum.show', compact('course'));
    }

    /** Move a chapter or lesson up/down within its parent (swap sort_order). */
    public function reorder(Request $request, string $type, int $id): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        if ($type === 'chapter') {
            $item = Chapter::findOrFail($id);
            $siblings = Chapter::where('course_id', $item->course_id)
                ->orderBy('sort_order')->orderBy('id')->get();
        } else {
            $item = Lesson::findOrFail($id);
            $siblings = Lesson::where('chapter_id', $item->chapter_id)
                ->orderBy('sort_order')->orderBy('id')->get();
        }

        // Normalise to 1..n first so swaps are always meaningful.
        foreach ($siblings as $i => $sibling) {
            if ($sibling->sort_order !== $i + 1) {
                $sibling->update(['sort_order' => $i + 1]);
            }
        }
        $siblings = $siblings->fresh();
        $index = $siblings->search(fn ($s) => $s->id === $item->id);
        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index !== false && isset($siblings[$swapIndex])) {
            $other = $siblings[$swapIndex];
            [$a, $b] = [$item->fresh()->sort_order, $other->sort_order];
            $item->update(['sort_order' => $b]);
            $other->update(['sort_order' => $a]);
        }

        return back()->with('success', ucfirst($type).' moved '.$direction.'.');
    }

    /** Bulk-create lessons in a chapter: one per line, "Title | Video URL". */
    public function bulkLessons(Request $request, Chapter $chapter): RedirectResponse
    {
        $validated = $request->validate([
            'bulk' => ['required', 'string', 'max:20000'],
            'is_free_preview' => ['nullable', 'boolean'],
        ]);

        $nextSort = (int) $chapter->lessons()->max('sort_order');
        $created = 0;
        foreach (preg_split('/\r\n|\r|\n/', $validated['bulk']) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            [$title, $url] = array_pad(array_map('trim', explode('|', $line, 2)), 2, null);
            if ($title === '') {
                continue;
            }
            Lesson::create([
                'chapter_id' => $chapter->id,
                'title' => Str::limit($title, 255, ''),
                'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
                'video_url' => $url && filter_var($url, FILTER_VALIDATE_URL) ? $url : null,
                'is_free_preview' => $request->boolean('is_free_preview'),
                'sort_order' => ++$nextSort,
                'status' => 'published',
            ]);
            $created++;
        }

        return back()->with('success', "{$created} lesson(s) added to {$chapter->title}. Add durations/descriptions via Edit if needed.");
    }

    /** Enrolled students + completion % for a course. */
    public function progress(Course $course): View
    {
        $lessonIds = $course->lessons()->where('lessons.status', 'published')->pluck('lessons.id');
        $total = $lessonIds->count();

        $students = $course->enrolments()
            ->whereIn('status', ['approved', 'completed'])
            ->with('user:id,name,email,phone')
            ->get()
            ->map(function ($enrolment) use ($lessonIds, $total) {
                $completed = LessonProgress::where('user_id', $enrolment->user_id)
                    ->whereIn('lesson_id', $lessonIds)->whereNotNull('completed_at')->count();
                $enrolment->completed_lessons = $completed;
                $enrolment->percent = $total > 0 ? (int) round($completed / $total * 100) : 0;

                return $enrolment;
            })
            ->sortByDesc('percent')->values();

        return view('admin.curriculum.progress', compact('course', 'students', 'total'));
    }
}

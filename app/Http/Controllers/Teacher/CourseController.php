<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use App\Support\TeacherAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Batch 8 — teacher's own courses + curriculum.
 * Teachers edit description/subtitle/thumbnail/duration and the full
 * curriculum; price, discount, status, featured and program mapping
 * stay admin-only (not accepted here even if submitted).
 */
class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = TeacherAccess::profile($request->user());
        $courses = TeacherAccess::courses($teacher);
        foreach ($courses as $course) {
            $course->enrolled_count = $course->enrolments()
                ->whereIn('status', ['approved', 'completed'])->count();
            $course->pending_count = $course->enrolments()->pending()->count();
            $course->lessons_total = $course->lessons()->count();
        }

        return view('teacher.courses.index', compact('teacher', 'courses'));
    }

    public function edit(Request $request, Course $course): View
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertCourse($teacher, $course);

        return view('teacher.courses.edit', compact('teacher', 'course'));
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertCourse($teacher, $course);

        $data = $request->validate([
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'duration_text' => ['nullable', 'string', 'max:255'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
        ]);

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('courses', 'public');
            if ($course->thumbnail && ! str_starts_with($course->thumbnail, 'images/')
                && Storage::disk('public')->exists($course->thumbnail)) {
                Storage::disk('public')->delete($course->thumbnail);
            }
        } else {
            unset($data['thumbnail']);
        }

        $course->update($data);

        return back()->with('success', 'Course details saved. Price and publish status are managed by the academy admin.');
    }

    /** Curriculum manager scoped to an own course. */
    public function curriculum(Request $request, Course $course): View
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertCourse($teacher, $course);
        $course->load(['chapters' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')
            ->with(['lessons' => fn ($l) => $l->orderBy('sort_order')->orderBy('id')])]);

        return view('teacher.courses.curriculum', compact('teacher', 'course'));
    }

    public function storeChapter(Request $request, Course $course): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertCourse($teacher, $course);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);
        Chapter::create([
            'course_id' => $course->id,
            'title' => $data['title'],
            'slug' => Str::slug($data['title']).'-'.Str::lower(Str::random(5)),
            'description' => $data['description'] ?? null,
            'sort_order' => (int) $course->chapters()->max('sort_order') + 1,
            'status' => 'published',
        ]);

        return back()->with('success', 'Chapter added.');
    }

    public function updateChapter(Request $request, Chapter $chapter): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertChapter($teacher, $chapter);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:published,draft'],
        ]);
        $chapter->update($data);

        return back()->with('success', 'Chapter saved.');
    }

    public function destroyChapter(Request $request, Chapter $chapter): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertChapter($teacher, $chapter);
        $chapter->lessons()->delete();
        $chapter->delete();

        return back()->with('success', 'Chapter and its lessons deleted.');
    }

    public function storeLesson(Request $request, Chapter $chapter): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertChapter($teacher, $chapter);
        $data = $this->lessonData($request);
        Lesson::create([
            'chapter_id' => $chapter->id,
            'slug' => Str::slug($data['title']).'-'.Str::lower(Str::random(5)),
            'sort_order' => (int) $chapter->lessons()->max('sort_order') + 1,
            ...$data,
        ]);

        return back()->with('success', 'Lesson added.');
    }

    public function updateLesson(Request $request, Lesson $lesson): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertLesson($teacher, $lesson);
        $lesson->update($this->lessonData($request, $lesson));

        return back()->with('success', 'Lesson saved.');
    }

    public function destroyLesson(Request $request, Lesson $lesson): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertLesson($teacher, $lesson);
        if ($lesson->notes_path && Storage::disk('local')->exists($lesson->notes_path)) {
            Storage::disk('local')->delete($lesson->notes_path);
        }
        $lesson->delete();

        return back()->with('success', 'Lesson deleted.');
    }

    /** Bulk-create lessons: one per line, "Title | Video URL" (Batch 6 format). */
    public function bulkLessons(Request $request, Chapter $chapter): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertChapter($teacher, $chapter);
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

        return back()->with('success', "{$created} lesson(s) added to {$chapter->title}.");
    }

    /** Move a chapter/lesson up/down within its parent (own courses only). */
    public function reorder(Request $request, string $type, int $id): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        if ($type === 'chapter') {
            $item = Chapter::findOrFail($id);
            TeacherAccess::assertChapter($teacher, $item);
            $siblings = Chapter::where('course_id', $item->course_id)
                ->orderBy('sort_order')->orderBy('id')->get();
        } else {
            $item = Lesson::findOrFail($id);
            TeacherAccess::assertLesson($teacher, $item);
            $siblings = Lesson::where('chapter_id', $item->chapter_id)
                ->orderBy('sort_order')->orderBy('id')->get();
        }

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

    private function lessonData(Request $request, ?Lesson $existing = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_free_preview' => ['nullable', 'boolean'],
            'status' => ['required', 'in:published,draft,archived'],
            'notes' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
        ]);
        $data['is_free_preview'] = $request->boolean('is_free_preview');

        if ($request->hasFile('notes')) {
            // Private disk, same as admin (Batch 6): enrolled-only download.
            $data['notes_path'] = $request->file('notes')->store('lesson-notes', 'local');
            if ($existing?->notes_path && Storage::disk('local')->exists($existing->notes_path)) {
                Storage::disk('local')->delete($existing->notes_path);
            }
        }
        unset($data['notes']);

        return $data;
    }
}

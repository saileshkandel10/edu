<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Support\CourseProgress;
use App\Support\VideoEmbed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Batch 6 — recorded lesson player.
 *
 * Access rule: a published lesson opens for (a) anyone when it is a free
 * preview, (b) the admin, or (c) a student with an approved/completed
 * enrolment in the course. Everyone else gets a login redirect (guest)
 * or a locked page with an enrol CTA — the video URL is never rendered
 * for them.
 */
class LearnController extends Controller
{
    public function show(Request $request, Course $course, Lesson $lesson)
    {
        $this->assertLessonInCourse($course, $lesson);
        $user = $request->user();

        if (! $this->canWatch($request, $course, $lesson)) {
            return $this->locked($request, $course, $lesson);
        }

        $chapters = $course->chapters()->published()
            ->with(['lessons' => fn ($q) => $q->published()
                ->select('id', 'chapter_id', 'title', 'duration_minutes', 'is_free_preview', 'sort_order', 'status')
                ->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')->orderBy('id')->get();

        $ordered = CourseProgress::orderedLessons($course);
        $index = $ordered->search(fn (Lesson $l) => $l->id === $lesson->id);
        $prev = $index > 0 ? $ordered[$index - 1] : null;
        $next = $index !== false && $index < $ordered->count() - 1 ? $ordered[$index + 1] : null;

        $progress = null;
        $completedIds = [];
        if ($user) {
            // Record last opened (continue-learning / resume).
            $progress = LessonProgress::firstOrNew(['user_id' => $user->id, 'lesson_id' => $lesson->id]);
            $progress->last_opened_at = now();
            $progress->save();
            $completedIds = LessonProgress::where('user_id', $user->id)
                ->whereIn('lesson_id', $ordered->pluck('id'))
                ->whereNotNull('completed_at')->pluck('lesson_id')->all();
        }

        return view('learn.show', [
            'course' => $course,
            'lesson' => $lesson,
            'chapter' => $lesson->chapter,
            'chapters' => $chapters,
            'embed' => VideoEmbed::fromUrl($lesson->video_url),
            'prev' => $prev,
            'next' => $next,
            'progress' => $progress,
            'completedIds' => $completedIds,
            'courseProgress' => CourseProgress::forUser($course, $user),
            'canWatchAll' => $user && ($user->isAdmin() || $this->hasApprovedEnrolment($request, $course)),
        ]);
    }

    /** Mark complete / incomplete (manual button + player auto-complete). */
    public function complete(Request $request, Course $course, Lesson $lesson): RedirectResponse|JsonResponse
    {
        $this->assertLessonInCourse($course, $lesson);
        if (! $this->canWatch($request, $course, $lesson)) {
            abort(403);
        }
        $validated = $request->validate(['completed' => ['nullable', 'boolean']]);
        $completed = $validated['completed'] ?? true;

        $progress = LessonProgress::firstOrNew(['user_id' => $request->user()->id, 'lesson_id' => $lesson->id]);
        $progress->completed_at = $completed ? ($progress->completed_at ?? now()) : null;
        $progress->last_opened_at = now();
        $progress->save();

        if ($request->expectsJson()) {
            return response()->json(['completed' => $completed,
                'course_percent' => CourseProgress::forUser($course, $request->user())['percent']]);
        }

        return back()->with('success', $completed ? 'Lesson marked complete. Well done!' : 'Lesson marked as not completed.');
    }

    /** Periodic resume-position save (HTML5 MP4 player). */
    public function position(Request $request, Course $course, Lesson $lesson): JsonResponse
    {
        $this->assertLessonInCourse($course, $lesson);
        if (! $this->canWatch($request, $course, $lesson)) {
            abort(403);
        }
        $validated = $request->validate(['position_seconds' => ['required', 'integer', 'min:0', 'max:86400']]);

        $progress = LessonProgress::firstOrNew(['user_id' => $request->user()->id, 'lesson_id' => $lesson->id]);
        $progress->last_position_seconds = $validated['position_seconds'];
        $progress->last_opened_at = now();
        $progress->save();

        return response()->json(['saved' => true]);
    }

    /** Protected lesson notes PDF (private disk, same access rule). */
    public function notes(Request $request, Course $course, Lesson $lesson): StreamedResponse
    {
        $this->assertLessonInCourse($course, $lesson);
        if (! $this->canWatch($request, $course, $lesson)) {
            abort(403);
        }
        abort_unless($lesson->notes_path, 404);

        // New uploads live on the private 'local' disk; older Batch 2
        // uploads may still be on 'public' — serve either, but only
        // through this authorized route.
        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($lesson->notes_path)) {
                return Storage::disk($disk)->download($lesson->notes_path,
                    str($lesson->title)->slug().'-notes.pdf');
            }
        }
        abort(404);
    }

    private function assertLessonInCourse(Course $course, Lesson $lesson): void
    {
        $lesson->loadMissing('chapter');
        abort_unless($lesson->chapter && $lesson->chapter->course_id === $course->id, 404);
        abort_unless($lesson->status === 'published' && $lesson->chapter->status === 'published', 404);
        abort_unless($course->status === 'published' || (auth()->user()?->isAdmin() ?? false), 404);
    }

    private function hasApprovedEnrolment(Request $request, Course $course): bool
    {
        $user = $request->user();

        return $user && $user->enrolments()
            ->where('course_id', $course->id)
            ->whereIn('status', ['approved', 'completed'])
            ->exists();
    }

    private function canWatch(Request $request, Course $course, Lesson $lesson): bool
    {
        if ($lesson->is_free_preview) {
            return true;
        }
        $user = $request->user();

        return $user && ($user->isAdmin() || $this->hasApprovedEnrolment($request, $course));
    }

    private function locked(Request $request, Course $course, Lesson $lesson)
    {
        if (! $request->user()) {
            return redirect()->guest(route('login'))
                ->with('error', 'Please log in to watch this lesson. Free preview lessons are open to everyone.');
        }

        $enrolment = $request->user()->enrolments()->where('course_id', $course->id)->latest()->first();

        return response()->view('learn.locked', compact('course', 'lesson', 'enrolment'), 403);
    }
}

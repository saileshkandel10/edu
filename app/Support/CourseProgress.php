<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Support\Collection;

/** Completion math + continue-learning for one student/course. */
class CourseProgress
{
    /** Published lessons of a course in curriculum order (chapter, then lesson). */
    public static function orderedLessons(Course $course): Collection
    {
        return Lesson::query()
            ->join('chapters', 'chapters.id', '=', 'lessons.chapter_id')
            ->where('chapters.course_id', $course->id)
            ->where('chapters.status', 'published')
            ->where('lessons.status', 'published')
            ->orderBy('chapters.sort_order')->orderBy('chapters.id')
            ->orderBy('lessons.sort_order')->orderBy('lessons.id')
            ->select('lessons.*')
            ->get();
    }

    /** @return array{total:int, completed:int, percent:int, total_minutes:int, continue:?Lesson, completed_ids:array} */
    public static function forUser(Course $course, ?User $user): array
    {
        $lessons = self::orderedLessons($course);
        $completedIds = [];
        if ($user && $lessons->isNotEmpty()) {
            $completedIds = LessonProgress::where('user_id', $user->id)
                ->whereIn('lesson_id', $lessons->pluck('id'))
                ->whereNotNull('completed_at')
                ->pluck('lesson_id')->all();
        }
        $total = $lessons->count();
        $completed = count($completedIds);

        return [
            'total' => $total,
            'completed' => $completed,
            'percent' => $total > 0 ? (int) round($completed / $total * 100) : 0,
            'total_minutes' => (int) $lessons->sum('duration_minutes'),
            'continue' => $lessons->first(fn (Lesson $l) => ! in_array($l->id, $completedIds, true)) ?? $lessons->first(),
            'completed_ids' => $completedIds,
        ];
    }
}

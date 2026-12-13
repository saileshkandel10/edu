<?php

namespace App\Support;

use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LiveClass;
use App\Models\StudyMaterial;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Batch 8 ownership rules for the teacher dashboard.
 * A teacher owns: courses linked via course_teacher, live classes with
 * teacher_id = own profile, and study materials with teacher_id = own
 * profile. Everything else is 403 — checked here, used by every
 * teacher controller so the rule cannot drift between pages.
 */
class TeacherAccess
{
    public static function profile(User $user): Teacher
    {
        // Fresh query (not the cached relation) so admin changes apply at once.
        $profile = $user->teacherProfile()->first();
        abort_unless($profile, 403, 'Your login is not linked to a teacher profile yet.');

        return $profile;
    }

    /** @return Collection<int, Course> */
    public static function courses(Teacher $teacher): Collection
    {
        return $teacher->courses()->orderBy('courses.sort_order')->orderBy('courses.id')->get();
    }

    /** @return array<int, int> */
    public static function courseIds(Teacher $teacher): array
    {
        return $teacher->courses()->pluck('courses.id')->all();
    }

    public static function ownsCourse(Teacher $teacher, Course|int $course): bool
    {
        $id = $course instanceof Course ? $course->id : $course;

        return $teacher->courses()->where('courses.id', $id)->exists();
    }

    public static function assertCourse(Teacher $teacher, Course|int $course): void
    {
        abort_unless(self::ownsCourse($teacher, $course), 403,
            'This course is not assigned to you.');
    }

    public static function assertChapter(Teacher $teacher, Chapter $chapter): void
    {
        self::assertCourse($teacher, (int) $chapter->course_id);
    }

    public static function assertLesson(Teacher $teacher, Lesson $lesson): void
    {
        $lesson->loadMissing('chapter:id,course_id');
        abort_unless($lesson->chapter, 404);
        self::assertCourse($teacher, (int) $lesson->chapter->course_id);
    }

    public static function assertLiveClass(Teacher $teacher, LiveClass $liveClass): void
    {
        abort_unless((int) $liveClass->teacher_id === (int) $teacher->id, 403,
            'This live class is not assigned to you.');
    }

    public static function assertMaterial(Teacher $teacher, StudyMaterial $material): void
    {
        abort_unless((int) $material->teacher_id === (int) $teacher->id, 403,
            'This study material is not yours.');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Lesson;
use App\Models\LiveClass;
use App\Models\Order;
use App\Models\StudyMaterial;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Batch 8 — teacher dashboard ownership isolation + earnings. */
class TeacherDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Teacher $teacher;
    private User $teacherUser;
    private Course $course;
    private Teacher $otherTeacher;
    private User $otherUser;
    private Course $otherCourse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacherUser = User::factory()->teacher()->create(['name' => 'Ram Khadka']);
        $this->teacher = Teacher::factory()->create([
            'name' => 'Ram Khadka', 'user_id' => $this->teacherUser->id,
            'revenue_share_percent' => 40,
        ]);
        $this->course = Course::factory()->create(['title' => 'Derivative Finance', 'price' => 5000]);
        $this->teacher->courses()->attach($this->course);

        $this->otherUser = User::factory()->teacher()->create(['name' => 'Other Teacher']);
        $this->otherTeacher = Teacher::factory()->create([
            'name' => 'Other Teacher', 'user_id' => $this->otherUser->id,
            'revenue_share_percent' => 50,
        ]);
        $this->otherCourse = Course::factory()->create(['title' => 'Secret Other Course']);
        $this->otherTeacher->courses()->attach($this->otherCourse);
    }

    public function test_teacher_login_redirects_to_teacher_dashboard(): void
    {
        $this->teacherUser->update(['password' => Hash::make('teacher-pass-1')]);

        $this->post(route('login.attempt'), [
            'email' => $this->teacherUser->email, 'password' => 'teacher-pass-1',
        ])->assertRedirect(route('teacher.dashboard'));

        $this->get(route('teacher.dashboard'))->assertOk()->assertSee('Derivative Finance');
        // Header shows Teacher Dashboard, not student links.
        $this->get(route('home'))->assertOk()->assertSee('Teacher Dashboard');
    }

    public function test_student_and_admin_blocked_from_teacher_area(): void
    {
        $student = User::factory()->create();
        $this->actingAs($student)->get(route('teacher.dashboard'))->assertForbidden();
        $this->actingAs($student)->get(route('teacher.earnings'))->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('teacher.dashboard'))
            ->assertRedirect(route('admin.dashboard'));

        // Teacher cannot access admin.
        $this->actingAs($this->teacherUser)->get(route('admin.dashboard'))->assertForbidden();
        // Unlinked teacher account gets 403 with explanation.
        $unlinked = User::factory()->teacher()->create();
        $this->actingAs($unlinked)->get(route('teacher.dashboard'))->assertForbidden();
    }

    public function test_admin_creates_and_resets_teacher_login(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = Teacher::factory()->create(['name' => 'New Lecturer', 'user_id' => null]);

        $this->actingAs($admin)->get(route('admin.teachers.login', $profile))
            ->assertOk()->assertSee('No login yet');
        $this->actingAs($admin)->post(route('admin.teachers.login.save', $profile), [
            'email' => 'lecturer@example.com',
            'password' => 'lecturer-pass-1', 'password_confirmation' => 'lecturer-pass-1',
        ])->assertRedirect(route('admin.teachers.login', $profile));

        $profile->refresh();
        $this->assertNotNull($profile->user_id);
        $this->assertSame('teacher', $profile->user->role);
        $this->assertTrue(Hash::check('lecturer-pass-1', $profile->user->password));

        // Duplicate email rejected; reset works.
        $this->actingAs($admin)->post(route('admin.teachers.login.save', $profile), [
            'email' => $this->teacherUser->email,
        ])->assertSessionHasErrors('email');
        $this->actingAs($admin)->post(route('admin.teachers.login.save', $profile), [
            'email' => 'lecturer@example.com',
            'password' => 'lecturer-pass-2', 'password_confirmation' => 'lecturer-pass-2',
        ]);
        $this->assertTrue(Hash::check('lecturer-pass-2', $profile->fresh()->user->password));

        // Teachers list shows login status + revenue share.
        $this->actingAs($admin)->get(route('admin.teachers.index'))
            ->assertOk()->assertSee('Login linked')->assertSee('40%');
    }

    public function test_course_ownership_isolation_and_limited_edit(): void
    {
        $this->actingAs($this->teacherUser)->get(route('teacher.courses.index'))
            ->assertOk()->assertSee('Derivative Finance')->assertDontSee('Secret Other Course');

        // Other teacher's course: every action 403.
        $this->actingAs($this->teacherUser)->get(route('teacher.courses.edit', $this->otherCourse))->assertForbidden();
        $this->actingAs($this->teacherUser)->patch(route('teacher.courses.update', $this->otherCourse), [
            'description' => 'Hijack',
        ])->assertForbidden();
        $this->actingAs($this->teacherUser)->get(route('teacher.courses.curriculum', $this->otherCourse))->assertForbidden();
        $this->actingAs($this->teacherUser)->get(route('teacher.students.course', $this->otherCourse))->assertForbidden();

        // Own course: description editable, price/status ignored.
        $this->actingAs($this->teacherUser)->patch(route('teacher.courses.update', $this->course), [
            'subtitle' => 'BBA 8th Semester', 'description' => 'New outcomes',
            'duration_text' => 'Till board exam', 'price' => 1, 'status' => 'archived',
        ])->assertRedirect();
        $this->course->refresh();
        $this->assertSame('New outcomes', $this->course->description);
        $this->assertSame('5000.00', (string) $this->course->price);
        $this->assertSame('published', $this->course->status);
    }

    public function test_curriculum_edit_own_vs_other(): void
    {
        Storage::fake('local');
        $chapter = Chapter::factory()->create(['course_id' => $this->course->id, 'title' => 'Options']);
        $otherChapter = Chapter::factory()->create(['course_id' => $this->otherCourse->id]);
        $otherLesson = Lesson::factory()->create(['chapter_id' => $otherChapter->id]);

        // Create chapter + lesson + bulk in own course.
        $this->actingAs($this->teacherUser)->post(route('teacher.chapters.store', $this->course), [
            'title' => 'Futures',
        ])->assertRedirect();
        $this->assertDatabaseHas('chapters', ['course_id' => $this->course->id, 'title' => 'Futures']);

        $this->actingAs($this->teacherUser)->post(route('teacher.lessons.store', $chapter), [
            'title' => 'Call Options', 'video_url' => 'https://www.youtube.com/watch?v=abc123XYZ09',
            'is_free_preview' => 1, 'status' => 'published',
            'notes' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        ])->assertRedirect();
        $lesson = Lesson::where('title', 'Call Options')->firstOrFail();
        $this->assertTrue($lesson->is_free_preview);
        Storage::disk('local')->assertExists($lesson->notes_path);

        $this->actingAs($this->teacherUser)->post(route('teacher.lessons.bulk', $chapter), [
            'bulk' => "Put Options | https://youtu.be/abc123XYZ09\nSwaps",
        ])->assertRedirect();
        $this->assertSame(3, $chapter->lessons()->count());

        // Other teacher's chapter/lesson: 403 everywhere.
        $this->actingAs($this->teacherUser)->post(route('teacher.lessons.store', $otherChapter), [
            'title' => 'Hijack', 'status' => 'published',
        ])->assertForbidden();
        $this->actingAs($this->teacherUser)->patch(route('teacher.lessons.update', $otherLesson), [
            'title' => 'Hijack', 'status' => 'published',
        ])->assertForbidden();
        $this->actingAs($this->teacherUser)->delete(route('teacher.lessons.destroy', $otherLesson))->assertForbidden();
        $this->actingAs($this->teacherUser)->post(route('teacher.curriculum.reorder', ['lesson', $otherLesson->id]), [
            'direction' => 'up',
        ])->assertForbidden();
        $this->actingAs($this->teacherUser)->post(route('teacher.chapters.store', $this->otherCourse), [
            'title' => 'Hijack',
        ])->assertForbidden();
    }

    public function test_live_class_ownership_and_attendance(): void
    {
        $own = LiveClass::factory()->create([
            'teacher_id' => $this->teacher->id, 'course_id' => $this->course->id,
            'title' => 'My Live', 'starts_at' => now()->addDay(),
            'meeting_link' => 'https://meet.google.com/abc-defg-hij', 'status' => 'scheduled',
        ]);
        $other = LiveClass::factory()->create([
            'teacher_id' => $this->otherTeacher->id, 'course_id' => $this->otherCourse->id,
            'title' => 'Other Live', 'meeting_link' => 'https://us02web.zoom.us/j/OTHERSECRET',
            'status' => 'scheduled',
        ]);

        $this->actingAs($this->teacherUser)->get(route('teacher.live-classes.index'))
            ->assertOk()->assertSee('My Live')->assertDontSee('Other Live')
            ->assertDontSee('OTHERSECRET');

        // Create forces own teacher_id and only own courses allowed.
        $this->actingAs($this->teacherUser)->post(route('teacher.live-classes.store'), [
            'title' => 'New Class', 'course_id' => $this->course->id,
            'starts_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'meeting_link' => 'https://meet.google.com/xyz-abcd-efg', 'status' => 'scheduled',
            'teacher_id' => $this->otherTeacher->id,
        ])->assertRedirect(route('teacher.live-classes.index'));
        $created = LiveClass::where('title', 'New Class')->firstOrFail();
        $this->assertSame($this->teacher->id, $created->teacher_id);

        $this->actingAs($this->teacherUser)->post(route('teacher.live-classes.store'), [
            'title' => 'Bad Course', 'course_id' => $this->otherCourse->id, 'status' => 'scheduled',
        ])->assertSessionHasErrors('course_id');

        // Other class: edit/cancel/duplicate/attendance all 403.
        $this->actingAs($this->teacherUser)->get(route('teacher.live-classes.edit', $other))->assertForbidden();
        $this->actingAs($this->teacherUser)->post(route('teacher.live-classes.cancel', $other))->assertForbidden();
        $this->actingAs($this->teacherUser)->post(route('teacher.live-classes.duplicate-weekly', $other), ['weeks' => 4])->assertForbidden();
        $this->actingAs($this->teacherUser)->get(route('teacher.live-classes.attendance', $other))->assertForbidden();
        $this->actingAs($this->teacherUser)->get(route('teacher.live-classes.attendance-csv', $other))->assertForbidden();

        // Own duplicate + cancel + recording update.
        $this->actingAs($this->teacherUser)->post(route('teacher.live-classes.duplicate-weekly', $own), ['weeks' => 4])
            ->assertRedirect();
        $this->assertSame(5, LiveClass::where('teacher_id', $this->teacher->id)->where('title', 'My Live')->count());
        $this->actingAs($this->teacherUser)->patch(route('teacher.live-classes.update', $own), [
            'title' => 'My Live', 'course_id' => $this->course->id, 'status' => 'completed',
            'recording_url' => 'https://www.youtube.com/watch?v=rec123XYZ09',
            'recording_available' => 1,
        ])->assertRedirect();
        $this->assertTrue($own->fresh()->recording_available);
    }

    public function test_teacher_approves_enrolment_for_own_course_only(): void
    {
        $student = User::factory()->create(['name' => 'Pending Student']);
        $enrolment = Enrolment::factory()->create([
            'user_id' => $student->id, 'course_id' => $this->course->id, 'status' => 'pending',
        ]);
        $otherEnrolment = Enrolment::factory()->create([
            'course_id' => $this->otherCourse->id, 'status' => 'pending',
        ]);

        $this->actingAs($this->teacherUser)->get(route('teacher.students.index'))
            ->assertOk()->assertSee('Pending Student');

        $this->actingAs($this->teacherUser)->patch(route('teacher.enrolments.review', $otherEnrolment), [
            'decision' => 'approved',
        ])->assertForbidden();
        $this->assertSame('pending', $otherEnrolment->fresh()->status);

        $this->actingAs($this->teacherUser)->patch(route('teacher.enrolments.review', $enrolment), [
            'decision' => 'approved', 'note' => 'Welcome!',
        ])->assertRedirect();
        $enrolment->refresh();
        $this->assertSame('approved', $enrolment->status);
        $this->assertSame($this->teacherUser->id, $enrolment->reviewed_by);
        $this->assertSame('Welcome!', $enrolment->note);
    }

    public function test_materials_ownership(): void
    {
        Storage::fake('public');
        $mine = StudyMaterial::create([
            'title' => 'My Notes', 'slug' => 'my-notes', 'category' => 'notes',
            'teacher_id' => $this->teacher->id, 'course_id' => $this->course->id,
            'is_free' => true, 'status' => 'draft',
        ]);
        $theirs = StudyMaterial::create([
            'title' => 'Their Notes', 'slug' => 'their-notes', 'category' => 'notes',
            'teacher_id' => $this->otherTeacher->id, 'is_free' => true, 'status' => 'published',
        ]);

        $this->actingAs($this->teacherUser)->get(route('teacher.materials.index'))
            ->assertOk()->assertSee('My Notes')->assertDontSee('Their Notes');
        $this->actingAs($this->teacherUser)->get(route('teacher.materials.edit', $theirs))->assertForbidden();
        $this->actingAs($this->teacherUser)->delete(route('teacher.materials.destroy', $theirs))->assertForbidden();

        $this->actingAs($this->teacherUser)->post(route('teacher.materials.store'), [
            'title' => 'Old Questions', 'category' => 'previous-year',
            'course_id' => $this->course->id, 'is_free' => 1, 'status' => 'published',
            'file' => UploadedFile::fake()->create('old.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('teacher.materials.index'));
        $created = StudyMaterial::where('title', 'Old Questions')->firstOrFail();
        $this->assertSame($this->teacher->id, $created->teacher_id);
        Storage::disk('public')->assertExists($created->file_path);
    }

    public function test_earnings_math_and_isolation(): void
    {
        Order::factory()->create([
            'course_id' => $this->course->id, 'status' => 'paid',
            'total' => 5000, 'paid_at' => now(),
        ]);
        Order::factory()->create([
            'course_id' => $this->course->id, 'status' => 'paid',
            'total' => 3000, 'paid_at' => now()->subMonth(),
        ]);
        // Refunded + pending + other course must not count.
        Order::factory()->create(['course_id' => $this->course->id, 'status' => 'refunded', 'total' => 9999, 'paid_at' => now()]);
        Order::factory()->create(['course_id' => $this->course->id, 'status' => 'pending', 'total' => 8888]);
        Order::factory()->create(['course_id' => $this->otherCourse->id, 'status' => 'paid', 'total' => 7777, 'paid_at' => now()]);

        // 40% of (5000+3000) = 3200.
        $this->actingAs($this->teacherUser)->get(route('teacher.earnings'))
            ->assertOk()->assertSee('NPR 8,000.00')->assertSee('NPR 3,200.00')
            ->assertSee('Estimate only')->assertDontSee('7,777');

        // Other teacher sees only their own (50% of 7777).
        $this->actingAs($this->otherUser)->get(route('teacher.earnings'))
            ->assertOk()->assertSee('NPR 3,888.50')->assertDontSee('3,200');

        // Null share = not configured message.
        $this->teacher->update(['revenue_share_percent' => null]);
        $this->actingAs($this->teacherUser)->get(route('teacher.earnings'))
            ->assertOk()->assertSee('Revenue share not configured by academy');
    }

    public function test_profile_self_edit_and_password_change(): void
    {
        $this->teacherUser->update(['password' => Hash::make('old-pass-123')]);

        $this->actingAs($this->teacherUser)->patch(route('teacher.profile.update'), [
            'name' => 'Ram Khadka', 'qualification' => 'MBA, TU',
            'experience' => '10 years', 'bio' => 'Finance lecturer.',
            'facebook_url' => 'https://www.facebook.com/Aarem99',
            'revenue_share_percent' => 99, 'status' => 'archived',
        ])->assertRedirect();
        $this->teacher->refresh();
        $this->assertSame('MBA, TU', $this->teacher->qualification);
        $this->assertSame('40.00', (string) $this->teacher->revenue_share_percent);
        $this->assertSame('published', $this->teacher->status);

        $this->actingAs($this->teacherUser)->patch(route('teacher.profile.password'), [
            'current_password' => 'wrong', 'password' => 'new-pass-123',
            'password_confirmation' => 'new-pass-123',
        ])->assertSessionHasErrors('current_password');
        $this->actingAs($this->teacherUser)->patch(route('teacher.profile.password'), [
            'current_password' => 'old-pass-123', 'password' => 'new-pass-123',
            'password_confirmation' => 'new-pass-123',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('new-pass-123', $this->teacherUser->fresh()->password));
    }
}

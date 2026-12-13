<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use App\Support\CourseProgress;
use App\Support\VideoEmbed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LmsLessonsTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;
    private Chapter $chapter;
    private Lesson $lesson;
    private Lesson $preview;

    protected function setUp(): void
    {
        parent::setUp();
        $this->course = Course::factory()->create();
        $this->chapter = Chapter::factory()->create(['course_id' => $this->course->id]);
        $this->lesson = Lesson::factory()->create([
            'chapter_id' => $this->chapter->id, 'title' => 'Secret Lecture',
            'video_url' => 'https://www.youtube.com/watch?v=SECRETVID01', 'sort_order' => 2,
        ]);
        $this->preview = Lesson::factory()->preview()->create([
            'chapter_id' => $this->chapter->id, 'title' => 'Free Intro',
            'video_url' => 'https://youtu.be/PREVIEWVID1', 'sort_order' => 1,
        ]);
    }

    private function enrolled(string $status = 'approved'): User
    {
        $user = User::factory()->create();
        Enrolment::factory()->create(['user_id' => $user->id, 'course_id' => $this->course->id, 'status' => $status]);
        return $user;
    }

    public function test_guest_is_redirected_to_login_and_never_sees_video_url(): void
    {
        $this->get(route('learn.show', [$this->course, $this->lesson]))
            ->assertRedirect(route('login'));
        $this->get(route('courses.show', $this->course->slug))
            ->assertOk()->assertSee('Free preview')->assertDontSee('SECRETVID01')->assertDontSee('PREVIEWVID1');
    }

    public function test_non_enrolled_and_pending_students_get_locked_page_without_video(): void
    {
        foreach ([User::factory()->create(), $this->enrolled('pending'), $this->enrolled('rejected')] as $user) {
            $this->actingAs($user)->get(route('learn.show', [$this->course, $this->lesson]))
                ->assertStatus(403)->assertSee('enrolled students')->assertDontSee('SECRETVID01');
        }
    }

    public function test_enrolled_student_and_admin_can_watch(): void
    {
        $this->actingAs($this->enrolled())->get(route('learn.show', [$this->course, $this->lesson]))
            ->assertOk()->assertSee('youtube-nocookie.com/embed/SECRETVID01', false)
            ->assertSee('Free Intro')->assertSee('Mark as complete');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('learn.show', [$this->course, $this->lesson]))->assertOk();
    }

    public function test_preview_lesson_open_to_guest_and_student(): void
    {
        $this->get(route('learn.show', [$this->course, $this->preview]))
            ->assertOk()->assertSee('youtube-nocookie.com/embed/PREVIEWVID1', false)->assertSee('Free preview');
        $this->actingAs(User::factory()->create())
            ->get(route('learn.show', [$this->course, $this->preview]))->assertOk();
    }

    public function test_lesson_from_other_course_and_draft_404(): void
    {
        $other = Course::factory()->create();
        $this->actingAs($this->enrolled())->get(route('learn.show', [$other, $this->lesson]))->assertNotFound();
        $this->lesson->update(['status' => 'draft']);
        $this->actingAs($this->enrolled())->get(route('learn.show', [$this->course, $this->lesson]))->assertNotFound();
    }

    public function test_progress_complete_percent_and_continue(): void
    {
        $user = $this->enrolled();
        $this->actingAs($user)->postJson(route('learn.complete', [$this->course, $this->preview]), ['completed' => true])
            ->assertOk()->assertJson(['completed' => true, 'course_percent' => 50]);
        // Idempotent replay.
        $this->actingAs($user)->postJson(route('learn.complete', [$this->course, $this->preview]), ['completed' => true])->assertOk();
        $this->assertSame(1, LessonProgress::where('user_id', $user->id)->whereNotNull('completed_at')->count());

        $progress = CourseProgress::forUser($this->course, $user);
        $this->assertSame(2, $progress['total']);
        $this->assertSame(50, $progress['percent']);
        $this->assertSame($this->lesson->id, $progress['continue']->id);

        $this->actingAs($user)->get(route('my-courses'))->assertOk()->assertSee('50%')->assertSee('Continue');
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Continue Learning');

        // Non-enrolled cannot mark progress.
        $this->actingAs(User::factory()->create())
            ->postJson(route('learn.complete', [$this->course, $this->lesson]), ['completed' => true])
            ->assertStatus(403);
    }

    public function test_resume_position_saved(): void
    {
        $user = $this->enrolled();
        $this->actingAs($user)->postJson(route('learn.position', [$this->course, $this->lesson]), ['position_seconds' => 321])
            ->assertOk();
        $this->assertDatabaseHas('lesson_progress', ['user_id' => $user->id, 'lesson_id' => $this->lesson->id, 'last_position_seconds' => 321]);
    }

    public function test_prev_next_ordering(): void
    {
        $user = $this->enrolled();
        $this->actingAs($user)->get(route('learn.show', [$this->course, $this->preview]))
            ->assertOk()->assertSee('Next lesson')->assertDontSee('← Previous');
        $this->actingAs($user)->get(route('learn.show', [$this->course, $this->lesson]))
            ->assertOk()->assertSee('← Previous')->assertDontSee('Next lesson');
    }

    public function test_notes_download_authorization(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('lesson-notes/secret.pdf', '%PDF-test');
        $this->lesson->update(['notes_path' => 'lesson-notes/secret.pdf']);

        $this->get(route('learn.notes', [$this->course, $this->lesson]))->assertStatus(403);
        $this->actingAs(User::factory()->create())->get(route('learn.notes', [$this->course, $this->lesson]))->assertStatus(403);
        $this->actingAs($this->enrolled())->get(route('learn.notes', [$this->course, $this->lesson]))->assertOk();
    }

    public function test_video_embed_providers_and_rejects_unknown_hosts(): void
    {
        $this->assertSame('youtube', VideoEmbed::fromUrl('https://www.youtube.com/watch?v=abcDEF123_-')['provider']);
        $this->assertSame('youtube', VideoEmbed::fromUrl('https://youtu.be/abcDEF123_-')['provider']);
        $this->assertSame('youtube', VideoEmbed::fromUrl('https://www.youtube.com/shorts/abcDEF123_-')['provider']);
        $this->assertSame('https://player.vimeo.com/video/123456789?h=abc123',
            VideoEmbed::fromUrl('https://vimeo.com/123456789?h=abc123')['embed_url']);
        $this->assertSame('bunny', VideoEmbed::fromUrl('https://iframe.mediadelivery.net/embed/12345/abcdef12-3456-7890')['provider']);
        $this->assertSame('mp4', VideoEmbed::fromUrl('https://cdn.example.com/lecture.mp4')['provider']);
        $this->assertNull(VideoEmbed::fromUrl('https://evil.example.com/embed/123'));
        $this->assertNull(VideoEmbed::fromUrl('javascript:alert(1)'));
        $this->assertNull(VideoEmbed::fromUrl('https://www.youtube.com/watch?v="><script>'));
        $this->assertNull(VideoEmbed::fromUrl(null));
    }

    public function test_admin_curriculum_reorder_bulk_and_progress(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->enrolled();
        LessonProgress::factory()->completed()->create(['user_id' => $student->id, 'lesson_id' => $this->preview->id]);

        $this->actingAs($admin)->get(route('admin.curriculum.index'))->assertOk()->assertSee($this->course->title);
        $this->actingAs($admin)->get(route('admin.curriculum.show', $this->course))->assertOk()->assertSee('Secret Lecture');

        // Move secret lesson up: it becomes first.
        $this->actingAs($admin)->post(route('admin.curriculum.reorder', ['lesson', $this->lesson->id]), ['direction' => 'up'])
            ->assertRedirect();
        $this->assertSame($this->lesson->id, CourseProgress::orderedLessons($this->course)->first()->id);

        $this->actingAs($admin)->post(route('admin.curriculum.bulk-lessons', $this->chapter), [
            'bulk' => "Lecture A | https://youtu.be/AAAAAAAAAAA\nLecture B\n\n",
        ])->assertRedirect();
        $this->assertDatabaseHas('lessons', ['title' => 'Lecture A', 'video_url' => 'https://youtu.be/AAAAAAAAAAA']);
        $this->assertDatabaseHas('lessons', ['title' => 'Lecture B', 'video_url' => null]);

        $this->actingAs($admin)->get(route('admin.curriculum.progress', $this->course))
            ->assertOk()->assertSee($student->name)->assertSee('1/4');

        // Students cannot use admin curriculum.
        $this->actingAs($student)->get(route('admin.curriculum.index'))->assertStatus(403);
    }
}

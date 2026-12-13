<?php

namespace Tests\Feature;

use App\Models\AcademicLevel;
use App\Models\ClassAttendance;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\LiveClass;
use App\Models\Program;
use App\Models\Semester;
use App\Models\User;
use App\Notifications\LiveClassReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Batch 7 — live classes: join window, privacy, attendance, recordings. */
class LiveClassesTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;
    private User $student;
    private LiveClass $class;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-14 18:00:00', 'Asia/Kathmandu'));

        $this->course = Course::factory()->create(['title' => 'Derivative Finance']);
        $this->student = User::factory()->create();
        Enrolment::factory()->approved()->create([
            'user_id' => $this->student->id, 'course_id' => $this->course->id,
        ]);
        // Starts 19:00 NPT, 60 minutes, Zoom link is private.
        $this->class = LiveClass::factory()->create([
            'course_id' => $this->course->id,
            'title' => 'Derivatives Live',
            'starts_at' => Carbon::parse('2026-12-14 19:00:00', 'Asia/Kathmandu'),
            'duration_minutes' => 60,
            'meeting_link' => 'https://us02web.zoom.us/j/SECRETMEETING123',
            'recording_url' => 'https://www.youtube.com/watch?v=SECRETREC01',
            'recording_available' => false,
            'status' => 'scheduled',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_join_window_before_during_and_after(): void
    {
        // 18:00 — an hour early: blocked, link nowhere.
        $this->actingAs($this->student)->post(route('live-classes.join', $this->class))
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame(0, ClassAttendance::count());

        // 18:50 — inside the 15-minute early window: joins.
        Carbon::setTestNow(Carbon::parse('2026-12-14 18:50:00', 'Asia/Kathmandu'));
        $this->actingAs($this->student)->post(route('live-classes.join', $this->class))
            ->assertRedirect('https://us02web.zoom.us/j/SECRETMEETING123');

        // 19:30 — live now: still joins, attendance not duplicated.
        Carbon::setTestNow(Carbon::parse('2026-12-14 19:30:00', 'Asia/Kathmandu'));
        $this->actingAs($this->student)->post(route('live-classes.join', $this->class))
            ->assertRedirect('https://us02web.zoom.us/j/SECRETMEETING123');
        $this->assertSame(1, ClassAttendance::count());
        $this->assertTrue(ClassAttendance::first()->joined_at
            ->equalTo(Carbon::parse('2026-12-14 18:50:00', 'Asia/Kathmandu')));

        // 20:01 — ended: blocked.
        Carbon::setTestNow(Carbon::parse('2026-12-14 20:01:00', 'Asia/Kathmandu'));
        $this->actingAs($this->student)->post(route('live-classes.join', $this->class))
            ->assertRedirect()->assertSessionHas('error');
    }

    public function test_guest_and_non_enrolled_blocked_and_link_absent_everywhere(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 19:05:00', 'Asia/Kathmandu'));

        $this->post(route('live-classes.join', $this->class))->assertRedirect(route('login'));
        $this->get(route('live-classes.index'))->assertRedirect(route('login'));

        $outsider = User::factory()->create();
        $pending = User::factory()->create();
        Enrolment::factory()->create(['user_id' => $pending->id, 'course_id' => $this->course->id, 'status' => 'pending']);

        foreach ([$outsider, $pending] as $user) {
            $this->actingAs($user)->post(route('live-classes.join', $this->class))->assertForbidden();
            $this->actingAs($user)->get(route('live-classes.index'))
                ->assertOk()->assertDontSee('Derivatives Live')->assertDontSee('SECRETMEETING123');
            $this->actingAs($user)->get(route('dashboard'))
                ->assertOk()->assertDontSee('SECRETMEETING123')->assertDontSee('SECRETREC01');
        }

        // Even the enrolled student's pages never contain the raw links.
        $this->actingAs($this->student)->get(route('live-classes.index'))
            ->assertOk()->assertSee('Derivatives Live')->assertSee('Live now')
            ->assertDontSee('SECRETMEETING123')->assertDontSee('SECRETREC01');
        $this->actingAs($this->student)->get(route('dashboard'))
            ->assertOk()->assertSee('Derivatives Live')->assertDontSee('SECRETMEETING123');
        $this->actingAs($this->student)->get(route('my-courses'))
            ->assertOk()->assertDontSee('SECRETMEETING123');

        // Public homepage/course page stay clean too.
        $this->class->update(['featured' => true]);
        $this->get('/')->assertOk()->assertDontSee('SECRETMEETING123')->assertDontSee('SECRETREC01');
        $this->get(route('courses.show', $this->course->slug))
            ->assertOk()->assertDontSee('SECRETMEETING123')->assertDontSee('SECRETREC01');
    }

    public function test_program_matched_class_without_course(): void
    {
        $level = AcademicLevel::create(['name' => 'Master', 'slug' => 'master', 'status' => 'published']);
        $program = Program::create(['academic_level_id' => $level->id, 'name' => 'MBS', 'slug' => 'mbs', 'status' => 'published']);
        $semester = Semester::create(['academic_level_id' => $level->id, 'name' => '2nd Semester', 'semester_number' => 2, 'slug' => 'master-2', 'status' => 'published']);

        $programClass = LiveClass::factory()->create([
            'course_id' => null, 'program_id' => $program->id, 'semester_id' => $semester->id,
            'title' => 'MBS Orientation',
            'starts_at' => Carbon::parse('2026-12-14 18:30:00', 'Asia/Kathmandu'),
            'meeting_link' => 'https://meet.google.com/abc-defg-hij',
        ]);
        $this->assertSame('Google Meet', $programClass->platform_label);

        $mbsStudent = User::factory()->create(['program_id' => $program->id, 'semester_number' => 2]);
        $wrongSemester = User::factory()->create(['program_id' => $program->id, 'semester_number' => 1]);

        Carbon::setTestNow(Carbon::parse('2026-12-14 18:25:00', 'Asia/Kathmandu'));
        $this->actingAs($mbsStudent)->post(route('live-classes.join', $programClass))
            ->assertRedirect('https://meet.google.com/abc-defg-hij');
        $this->actingAs($wrongSemester)->post(route('live-classes.join', $programClass))->assertForbidden();
        $this->actingAs($this->student)->post(route('live-classes.join', $programClass))->assertForbidden();
    }

    public function test_recording_access_and_toggle(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'Asia/Kathmandu'));

        // Toggle off: even enrolled students get 404.
        $this->actingAs($this->student)->get(route('live-classes.recording', $this->class))->assertNotFound();

        $this->class->update(['recording_available' => true, 'status' => 'completed']);
        $this->actingAs($this->student)->get(route('live-classes.recording', $this->class))
            ->assertOk()->assertSee('youtube-nocookie.com/embed/SECRETREC01', false);
        $this->actingAs($this->student)->get(route('live-classes.index'))
            ->assertOk()->assertSee('Watch Recording')->assertDontSee('SECRETREC01');

        $outsider = User::factory()->create();
        $this->actingAs($outsider)->get(route('live-classes.recording', $this->class))->assertForbidden();
        auth()->logout();
        $this->get(route('live-classes.recording', $this->class))->assertRedirect(route('login'));
    }

    public function test_admin_duplicate_weekly_generates_nepal_time_occurrences(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.live-classes.duplicate-weekly', $this->class), ['weeks' => 4])
            ->assertRedirect()->assertSessionHas('success');

        $dates = LiveClass::where('title', 'Derivatives Live')->orderBy('starts_at')
            ->pluck('starts_at')
            ->map(fn ($d) => $d->copy()->timezone('Asia/Kathmandu')->format('Y-m-d h:i A'))->all();
        $this->assertSame([
            '2026-12-14 07:00 PM', '2026-12-21 07:00 PM', '2026-12-28 07:00 PM',
            '2027-01-04 07:00 PM', '2027-01-11 07:00 PM',
        ], $dates);
        // Copies keep the private link server-side but stay out of serialization.
        $copy = LiveClass::where('title', 'Derivatives Live')->latest('id')->first();
        $this->assertArrayNotHasKey('meeting_link', $copy->toArray());
        $this->assertArrayNotHasKey('recording_url', $copy->toArray());

        // TBA class cannot be duplicated.
        $tba = LiveClass::factory()->create(['starts_at' => null]);
        $this->actingAs($admin)->post(route('admin.live-classes.duplicate-weekly', $tba), ['weeks' => 4])
            ->assertSessionHas('error');
    }

    public function test_cancelled_class_shows_reason_and_blocks_join(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.live-classes.cancel', $this->class),
            ['cancel_reason' => 'Teacher unavailable, class moved to Friday.'])
            ->assertRedirect()->assertSessionHas('success');

        Carbon::setTestNow(Carbon::parse('2026-12-14 19:05:00', 'Asia/Kathmandu'));
        $this->actingAs($this->student)->get(route('live-classes.index'))
            ->assertOk()->assertSee('Cancelled')->assertSee('Teacher unavailable')
            ->assertDontSee('SECRETMEETING123');
        $this->actingAs($this->student)->post(route('live-classes.join', $this->class))
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame(0, ClassAttendance::count());
    }

    public function test_reminder_command_sends_once_and_respects_mail_config(): void
    {
        Notification::fake();

        // Mail not configured (array driver in tests): nothing sent/marked.
        $this->artisan('classes:send-reminders')->assertExitCode(0);
        Notification::assertNothingSent();
        $this->assertDatabaseCount('live_class_reminders', 0);

        // SMTP configured: one reminder to the enrolled student only.
        config(['mail.default' => 'smtp']);
        $outsider = User::factory()->create();
        $this->artisan('classes:send-reminders')->assertExitCode(0);
        Notification::assertSentTo($this->student, LiveClassReminder::class);
        Notification::assertNotSentTo($outsider, LiveClassReminder::class);
        $this->assertDatabaseCount('live_class_reminders', 1);

        // Second hourly run: no duplicates.
        $this->artisan('classes:send-reminders')->assertExitCode(0);
        Notification::assertSentToTimes($this->student, LiveClassReminder::class, 1);
        $this->assertDatabaseCount('live_class_reminders', 1);
    }

    public function test_dashboard_next_class_and_24h_reminder_notice(): void
    {
        // Class in 1 hour: reminder notice + join-not-yet state.
        $this->actingAs($this->student)->get(route('dashboard'))
            ->assertOk()->assertSee('Live class reminder')->assertSee('Derivatives Live')
            ->assertSee('Join opens 15 min before class')->assertDontSee('SECRETMEETING123');

        // Class in 3 days: no reminder notice.
        $this->class->update(['starts_at' => Carbon::parse('2026-12-17 19:00:00', 'Asia/Kathmandu')]);
        $this->actingAs($this->student)->get(route('dashboard'))
            ->assertOk()->assertDontSee('Live class reminder')->assertSee('Derivatives Live');
    }

    public function test_admin_timetable_attendance_and_csv(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        ClassAttendance::create([
            'live_class_id' => $this->class->id, 'user_id' => $this->student->id,
            'joined_at' => Carbon::parse('2026-12-14 18:55:00', 'Asia/Kathmandu'),
        ]);

        $this->actingAs($admin)->get(route('admin.live-classes.timetable'))
            ->assertOk()->assertSee('Derivatives Live')->assertSee('1 joined')
            ->assertDontSee('SECRETMEETING123');
        $this->actingAs($admin)->get(route('admin.live-classes.attendance', $this->class))
            ->assertOk()->assertSee($this->student->name)->assertSee($this->student->email);

        $csv = $this->actingAs($admin)->get(route('admin.live-classes.attendance-csv', $this->class));
        $csv->assertOk();
        $this->assertStringContainsString($this->student->email, $csv->streamedContent());

        // Students cannot reach admin timetable/attendance.
        $this->actingAs($this->student)->get(route('admin.live-classes.timetable'))->assertForbidden();
    }

    public function test_platform_autodetect_and_tba_state(): void
    {
        $this->assertSame('Zoom', $this->class->platform_label);
        $this->assertSame('other', LiveClass::detectPlatform('https://example.com/room/1'));
        $this->assertNull(LiveClass::detectPlatform(null));

        $tba = LiveClass::factory()->create(['course_id' => $this->course->id, 'starts_at' => null]);
        $this->assertSame('tba', $tba->state);
        $this->actingAs($this->student)->post(route('live-classes.join', $tba))
            ->assertRedirect()->assertSessionHas('error');
    }
}

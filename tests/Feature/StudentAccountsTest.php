<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Program;
use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/** Batch 4: student accounts + enrolment. */
class StudentAccountsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
    }

    private function program(string $slug = 'bba'): Program
    {
        return Program::where('slug', $slug)->firstOrFail();
    }

    private function registrationPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test Student',
            'email' => 'student@example.com',
            'phone' => '9812345678',
            'program_id' => $this->program('bba')->id,
            'semester_number' => 8,
            'university' => 'Tribhuvan University',
            'password' => 'student-password',
            'password_confirmation' => 'student-password',
        ], $overrides);
    }

    private function student(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'student',
            'phone' => '9812345678',
            'program_id' => $this->program('bba')->id,
            'semester_number' => 8,
            'university' => 'Tribhuvan University',
            'password' => Hash::make('student-password'),
        ], $overrides));
    }

    public function test_student_can_register_and_is_logged_in_to_dashboard(): void
    {
        $this->get('/register')->assertOk()->assertSee('Create Student Account');

        $this->post('/register', $this->registrationPayload())
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'student@example.com',
            'role' => 'student',
            'program_id' => $this->program('bba')->id,
            'semester_number' => 8,
            'university' => 'Tribhuvan University',
        ]);
        $this->get('/dashboard')->assertOk()
            ->assertSee('Namaste, Test Student')
            ->assertSee('BBA')
            ->assertSee('My Enrolments');
    }

    public function test_registration_validation(): void
    {
        // Duplicate email.
        $this->student(['email' => 'student@example.com']);
        $this->post('/register', $this->registrationPayload())
            ->assertSessionHasErrors('email');

        // Master program cannot have semester 8.
        $this->post('/register', $this->registrationPayload([
            'email' => 'other@example.com',
            'program_id' => $this->program('mbs')->id,
            'semester_number' => 8,
        ]))->assertSessionHasErrors('semester_number');

        // Password confirmation + unknown university.
        $this->post('/register', $this->registrationPayload([
            'email' => 'third@example.com',
            'password_confirmation' => 'different-password',
            'university' => 'Harvard',
        ]))->assertSessionHasErrors(['password', 'university']);

        $this->assertGuest();
    }

    public function test_registration_honeypot_creates_no_account(): void
    {
        $this->post('/register', $this->registrationPayload(['website' => 'http://spam.example']))
            ->assertRedirect(route('dashboard'));
        $this->assertDatabaseMissing('users', ['email' => 'student@example.com']);
        $this->assertGuest();
    }

    public function test_student_login_logout_and_wrong_password(): void
    {
        $student = $this->student(['email' => 'login@example.com']);

        $this->post('/login', ['email' => 'login@example.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'login@example.com', 'password' => 'student-password', 'remember' => '1'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($student);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_admin_logging_in_via_public_login_goes_to_admin(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'boss@example.com',
            'password' => Hash::make('admin-password'),
        ]);

        $this->post('/login', ['email' => 'boss@example.com', 'password' => 'admin-password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        // Admin hitting the student dashboard is sent to the admin panel.
        $this->get('/dashboard')->assertRedirect(route('admin.dashboard'));
    }

    public function test_student_gets_403_on_admin_and_guest_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/my-courses')->assertRedirect(route('login'));
        $this->get('/profile')->assertRedirect(route('login'));

        $course = Course::published()->firstOrFail();
        $this->get('/courses/'.$course->id.'/enrol')->assertRedirect(route('login'));

        $this->actingAs($this->student())->get('/admin')->assertForbidden();
        $this->actingAs($this->student())->get('/admin/enrolments')->assertForbidden();
        $this->actingAs($this->student())->get('/admin/students')->assertForbidden();
    }

    public function test_enrolment_request_duplicate_prevention_and_cancel(): void
    {
        $student = $this->student();
        $course = Course::published()->firstOrFail();

        $this->actingAs($student)->get('/courses/'.$course->id.'/enrol')
            ->assertOk()->assertSee('Request Enrolment')
            ->assertSee('Fees for this course are to be announced'); // Batch 5 copy for unpriced courses

        $this->actingAs($student)->post('/courses/'.$course->id.'/enrol')
            ->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('enrolments', [
            'user_id' => $student->id, 'course_id' => $course->id, 'status' => 'pending',
        ]);

        // Duplicate request does not create a second row.
        $this->actingAs($student)->post('/courses/'.$course->id.'/enrol')
            ->assertRedirect(route('dashboard'));
        $this->assertSame(1, Enrolment::where('user_id', $student->id)->count());

        // Cancel the pending request, then re-request is allowed.
        $enrolment = Enrolment::firstOrFail();
        $this->actingAs($student)->patch('/enrolments/'.$enrolment->id.'/cancel')
            ->assertRedirect();
        $this->assertSame('cancelled', $enrolment->fresh()->status);

        $this->actingAs($student)->post('/courses/'.$course->id.'/enrol');
        $this->assertSame(2, Enrolment::where('user_id', $student->id)->count());
        $this->assertSame(1, Enrolment::where('user_id', $student->id)->pending()->count());
    }

    public function test_student_cannot_cancel_another_students_enrolment(): void
    {
        $owner = $this->student();
        $other = $this->student();
        $enrolment = Enrolment::factory()->create([
            'user_id' => $owner->id,
            'course_id' => Course::published()->firstOrFail()->id,
        ]);

        $this->actingAs($other)->patch('/enrolments/'.$enrolment->id.'/cancel')
            ->assertForbidden();
        $this->assertSame('pending', $enrolment->fresh()->status);
    }

    public function test_admin_can_approve_and_reject_enrolments(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $student = $this->student();
        $course = Course::published()->firstOrFail();
        $enrolment = Enrolment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        $this->actingAs($admin)->get('/admin/enrolments')->assertOk()
            ->assertSee($student->name)->assertSee('Pending');
        $this->actingAs($admin)->get('/admin/enrolments?status=pending&program_id='.$student->program_id)
            ->assertOk()->assertSee($student->name);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Pending Enrolments');

        $this->actingAs($admin)->patch('/admin/enrolments/'.$enrolment->id.'/review', [
            'decision' => 'approved',
            'note' => 'Please confirm fee payment on WhatsApp.',
        ])->assertRedirect();

        $enrolment->refresh();
        $this->assertSame('approved', $enrolment->status);
        $this->assertSame($admin->id, $enrolment->reviewed_by);
        $this->assertNotNull($enrolment->reviewed_at);

        // Student sees the approval notice + course in My Courses.
        $this->actingAs($student)->get('/dashboard')->assertOk()
            ->assertSee('Enrolment approved')->assertSee($course->title);
        $this->actingAs($student)->get('/my-courses')->assertOk()->assertSee($course->title);

        // Reviewed enrolments cannot be reviewed again.
        $this->actingAs($admin)->patch('/admin/enrolments/'.$enrolment->id.'/review', [
            'decision' => 'rejected',
        ])->assertSessionHasErrors('decision');
        $this->assertSame('approved', $enrolment->fresh()->status);

        // Reject path.
        $second = Enrolment::factory()->create([
            'user_id' => $student->id,
            'course_id' => Course::published()->skip(1)->firstOrFail()->id,
        ]);
        $this->actingAs($admin)->patch('/admin/enrolments/'.$second->id.'/review', [
            'decision' => 'rejected', 'note' => 'Batch is full.',
        ]);
        $this->assertSame('rejected', $second->fresh()->status);
    }

    public function test_admin_students_list_and_detail_without_password(): void
    {
        $admin = User::factory()->admin()->create();
        $student = $this->student(['name' => 'Listed Student']);

        $this->actingAs($admin)->get('/admin/students')->assertOk()->assertSee('Listed Student');
        $this->actingAs($admin)->get('/admin/students?search=Listed')->assertOk()->assertSee('Listed Student');
        $response = $this->actingAs($admin)->get('/admin/students/'.$student->id);
        $response->assertOk()->assertSee('Listed Student')->assertDontSee($student->password);
        // Admin account is not a student profile.
        $this->actingAs($admin)->get('/admin/students/'.$admin->id)->assertNotFound();
    }

    public function test_profile_update_and_password_change(): void
    {
        $student = $this->student(['email' => 'profile@example.com']);

        $this->actingAs($student)->patch('/profile', [
            'name' => 'Renamed Student',
            'phone' => '9800000000',
            'program_id' => $this->program('mbs')->id,
            'semester_number' => 2,
            'university' => 'Pokhara University',
        ])->assertRedirect()->assertSessionHas('success');

        $student->refresh();
        $this->assertSame('Renamed Student', $student->name);
        $this->assertSame('Pokhara University', $student->university);
        $this->assertSame(2, $student->semester_number);

        // Wrong current password is rejected.
        $this->actingAs($student)->patch('/profile/password', [
            'current_password' => 'not-the-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($student)->patch('/profile/password', [
            'current_password' => 'student-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHas('success');
        $this->assertTrue(Hash::check('new-password-123', $student->fresh()->password));
    }

    public function test_password_reset_flow_with_broker_token(): void
    {
        $student = $this->student(['email' => 'reset@example.com']);
        $token = Password::broker()->createToken($student);

        $this->get('/forgot-password')->assertOk();
        $this->get('/reset-password/'.$token.'?email=reset@example.com')->assertOk();

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'reset-password-123',
            'password_confirmation' => 'reset-password-123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('reset-password-123', $student->fresh()->password));
    }

    public function test_email_verification_not_enforced_and_notice_renders(): void
    {
        $student = $this->student(['email_verified_at' => null]);

        // Dashboard and enrolment work without verification.
        $this->actingAs($student)->get('/dashboard')->assertOk()
            ->assertSee('Email not verified');
        $this->actingAs($student)->get('/email/verify')->assertOk()
            ->assertSee('Verify Your Email');

        // Resend with log mailer explains instead of breaking.
        $this->actingAs($student)->post('/email/verification-notification')
            ->assertRedirect()->assertSessionHas('error');
    }

    public function test_header_auth_state_and_enrol_buttons(): void
    {
        $course = Course::published()->firstOrFail();

        $this->get('/')->assertOk()->assertSee('Get Started');
        $this->get('/courses/'.$course->slug)->assertOk()->assertSee('Enrol Now');
        $this->get('/courses')->assertOk()->assertSee('Enrol Now');

        $student = $this->student(['name' => 'Header Student']);
        Enrolment::factory()->approved()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        $this->actingAs($student)->get('/')->assertOk()
            ->assertSee('Header Student')->assertSee('My Courses');
        $this->actingAs($student)->get('/courses/'.$course->slug)->assertOk()
            ->assertSee('Enrolled');
    }

    public function test_dashboard_hides_meeting_links(): void
    {
        $student = $this->student();
        $course = Course::published()->firstOrFail();
        Enrolment::factory()->approved()->create(['user_id' => $student->id, 'course_id' => $course->id]);
        \App\Models\LiveClass::create([
            'course_id' => $course->id,
            'title' => 'Secret Link Class',
            'status' => 'scheduled',
            'meeting_link' => 'https://meet.example/secret-batch4',
            'recording_url' => 'https://video.example/secret-batch4',
        ]);

        $this->actingAs($student)->get('/dashboard')->assertOk()
            ->assertSee('Secret Link Class')
            ->assertDontSee('secret-batch4');
        $this->actingAs($student)->get('/my-courses')->assertOk()
            ->assertDontSee('secret-batch4');
    }
}

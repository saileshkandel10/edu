<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enquiry;
use App\Models\LiveClass;
use App\Models\Setting;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/courses')->assertRedirect(route('admin.login'));
        $this->get('/admin/login')->assertOk()->assertSee('Admin');
    }

    public function test_non_admin_gets_403(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $this->actingAs($student)->get('/admin')->assertForbidden();
        $this->actingAs($student)->get('/admin/courses')->assertForbidden();
    }

    public function test_admin_can_log_in_and_see_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@arramedu.example',
            'password' => bcrypt('secret-password'),
        ]);

        $this->post('/admin/login', [
            'email' => 'admin@arramedu.example',
            'password' => 'secret-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk()->assertSee('Dashboard');
    }

    public function test_non_admin_cannot_log_in_to_admin(): void
    {
        User::factory()->create([
            'email' => 'student@example.com',
            'password' => bcrypt('secret-password'),
            'role' => 'student',
        ]);

        $this->post('/admin/login', [
            'email' => 'student@example.com',
            'password' => 'secret-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_course_crud(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/courses', [
            'title' => 'MBS Management Accounting Test Course',
            'type' => 'both',
            'price' => '2500',
            'status' => 'published',
            'featured' => '1',
        ])->assertRedirect(route('admin.courses.index'));

        $course = Course::where('slug', 'mbs-management-accounting-test-course')->first();
        $this->assertNotNull($course);
        $this->assertTrue($course->featured);

        $this->actingAs($admin)->put("/admin/courses/{$course->id}", [
            'title' => 'MBS Management Accounting Updated',
            'slug' => $course->slug,
            'type' => 'live',
            'status' => 'draft',
        ])->assertRedirect(route('admin.courses.index'));

        $this->assertSame('MBS Management Accounting Updated', $course->fresh()->title);
        $this->assertSame('draft', $course->fresh()->status);

        $this->actingAs($admin)->delete("/admin/courses/{$course->id}")
            ->assertRedirect(route('admin.courses.index'));
        $this->assertSoftDeleted($course);
    }

    public function test_admin_teacher_and_live_class_crud(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/teachers', [
            'name' => 'Test Teacher',
            'subjects_text' => 'Management Accounting',
            'status' => 'published',
        ])->assertRedirect(route('admin.teachers.index'));

        $teacher = Teacher::where('slug', 'test-teacher')->firstOrFail();

        $this->actingAs($admin)->post('/admin/live-classes', [
            'title' => 'MBS 2nd Semester Management Accounting',
            'topic' => 'Model question practice',
            'teacher_id' => $teacher->id,
            'starts_at' => null, // schedule to be announced
            'meeting_link' => 'https://meet.example.com/private-link',
            'status' => 'scheduled',
            'featured' => '1',
        ])->assertRedirect(route('admin.live-classes.index'));

        $live = LiveClass::firstOrFail();
        $this->assertNull($live->starts_at);
        $this->assertSame('Schedule to be announced', $live->schedule_label);
        // Meeting link must never be exposed in serialized/public output.
        $this->assertArrayNotHasKey('meeting_link', $live->toArray());

        $this->actingAs($admin)->delete("/admin/live-classes/{$live->id}");
        $this->assertDatabaseMissing('live_classes', ['id' => $live->id]);

        $this->actingAs($admin)->delete("/admin/teachers/{$teacher->id}");
        $this->assertSoftDeleted($teacher);
    }

    public function test_admin_settings_update(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put('/admin/settings', [
            'site_name' => 'Aarem Online Educational Academy',
            'contact_phone' => '+977-9800000000',
            'contact_whatsapp' => '9779800000000',
        ])->assertRedirect(route('admin.settings.index'));

        $this->assertSame('+977-9800000000', Setting::get('contact_phone'));
    }

    public function test_enquiry_mark_read_and_replied(): void
    {
        $admin = $this->admin();
        $enquiry = Enquiry::factory()->create(['status' => 'new']);

        // Viewing marks it read.
        $this->actingAs($admin)->get("/admin/enquiries/{$enquiry->id}")->assertOk();
        $this->assertSame('read', $enquiry->fresh()->status);
        $this->assertNotNull($enquiry->fresh()->read_at);

        $this->actingAs($admin)
            ->patch("/admin/enquiries/{$enquiry->id}/status", ['status' => 'replied'])
            ->assertRedirect();
        $this->assertSame('replied', $enquiry->fresh()->status);
        $this->assertNotNull($enquiry->fresh()->replied_at);
    }

    public function test_admin_pages_render(): void
    {
        $admin = $this->admin();
        $this->seed(\Database\Seeders\DemoContentSeeder::class);

        // Pre-pivot admin bookmarks redirect to the new sections.
        $this->actingAs($admin)->get('/admin/classes')->assertRedirect('/admin/semesters')->assertStatus(301);
        $this->actingAs($admin)->get('/admin/streams')->assertRedirect('/admin/programs')->assertStatus(301);

        foreach ([
            '/admin', '/admin/courses', '/admin/courses/create', '/admin/teachers',
            '/admin/live-classes', '/admin/levels', '/admin/semesters', '/admin/programs',
            '/admin/subjects', '/admin/chapters', '/admin/lessons', '/admin/materials',
            '/admin/articles', '/admin/testimonials', '/admin/faqs',
            '/admin/enquiries', '/admin/settings',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_admin_uploads_course_thumbnail_and_material_pdf(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        // 1x1 transparent PNG
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII=');
        $thumbPath = tempnam(sys_get_temp_dir(), 'thumb').'.png';
        file_put_contents($thumbPath, $png);

        $this->actingAs($admin)->post('/admin/courses', [
            'title' => 'Upload Test Course',
            'type' => 'recorded',
            'status' => 'published',
            'thumbnail' => new UploadedFile($thumbPath, 'thumb.png', 'image/png', null, true),
        ])->assertRedirect(route('admin.courses.index'));

        $course = Course::where('slug', 'upload-test-course')->firstOrFail();
        $this->assertNotEmpty($course->thumbnail);
        Storage::disk('public')->assertExists($course->thumbnail);

        $pdfPath = tempnam(sys_get_temp_dir(), 'notes').'.pdf';
        file_put_contents($pdfPath, "%PDF-1.4\n% demo\n");

        $this->actingAs($admin)->post('/admin/materials', [
            'title' => 'Upload Test Notes',
            'category' => 'notes',
            'status' => 'published',
            'file_path' => new UploadedFile($pdfPath, 'notes.pdf', 'application/pdf', null, true),
        ])->assertRedirect(route('admin.materials.index'));

        $material = \App\Models\StudyMaterial::where('slug', 'upload-test-notes')->firstOrFail();
        $this->assertNotEmpty($material->file_path);
        Storage::disk('public')->assertExists($material->file_path);
    }
}

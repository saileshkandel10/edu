<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Batch 9 — security headers, error pages, SEO, IDOR + upload checks. */
class HardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
    }

    public function test_security_headers_present_on_public_pages(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'");
    }

    public function test_branded_404_page_without_stack_trace(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Aarem Online Educational Academy')
            ->assertDontSee('Stack trace');
    }

    public function test_robots_disallows_private_areas(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        foreach (['/admin', '/teacher', '/dashboard', '/orders', '/learn/', '/payments/'] as $path) {
            $this->assertStringContainsString('Disallow: '.$path, $robots);
        }
        $this->assertStringContainsString('Sitemap: /sitemap.xml', $robots);
    }

    public function test_sitemap_includes_programs_courses_blog_and_policy_pages(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/programs/mbs', false)
            ->assertSee('/courses/', false)
            ->assertSee('/blog', false)
            ->assertSee('/refund-policy', false)
            ->assertDontSee('/admin', false)
            ->assertDontSee('/dashboard', false);
    }

    public function test_organization_json_ld_present_and_analytics_absent_by_default(): void
    {
        config(['analytics.ga_measurement_id' => null, 'analytics.google_site_verification' => null]);

        $this->get('/')
            ->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('EducationalOrganization', false)
            ->assertSee('https://www.facebook.com/Aarem99', false)
            ->assertDontSee('googletagmanager.com', false)
            ->assertDontSee('google-site-verification', false);
    }

    public function test_analytics_render_only_when_env_configured(): void
    {
        config([
            'analytics.ga_measurement_id' => 'G-TEST12345',
            'analytics.google_site_verification' => 'verify-token-123',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('googletagmanager.com/gtag/js?id=G-TEST12345', false)
            ->assertSee('google-site-verification', false)
            ->assertSee('verify-token-123', false);
    }

    public function test_course_json_ld_without_offers_when_price_unpublished(): void
    {
        $course = Course::published()->whereNull('price')->firstOrFail();

        $this->get(route('courses.show', $course->slug))
            ->assertOk()
            ->assertSee('"@type":"Course"', false)
            ->assertDontSee('"@type":"Offer"', false);
    }

    public function test_student_cannot_view_another_students_order_or_receipt(): void
    {
        $owner = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);
        $course = Course::published()->firstOrFail();
        $order = Order::create([
            'order_number' => 'AAR-TEST-000001',
            'user_id' => $owner->id,
            'course_id' => $course->id,
            'amount' => 1000, 'discount' => 0, 'total' => 1000,
            'currency' => 'NPR', 'status' => 'pending',
            'payment_method' => 'manual',
        ]);

        $this->actingAs($other)->get(route('orders.show', $order))->assertForbidden();
        $this->actingAs($other)->get(route('orders.invoice', $order))->assertForbidden();
        $this->actingAs($other)->get(route('orders.receipt', $order))->assertForbidden();
        $this->actingAs($owner)->get(route('orders.show', $order))->assertOk();
    }

    public function test_svg_and_script_uploads_are_rejected_for_images_and_receipts(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $course = Course::published()->firstOrFail();

        // SVG can carry script — must not pass the image validation.
        $svg = UploadedFile::fake()->createWithContent(
            'thumb.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
        );
        $this->actingAs($admin)
            ->put(route('admin.courses.update', $course), [
                'title' => $course->title,
                'slug' => $course->slug,
                'status' => $course->status,
                'type' => $course->type,
                'thumbnail' => $svg,
            ])
            ->assertSessionHasErrors('thumbnail');

        // Receipts: only jpg/png/webp/pdf.
        $student = User::factory()->create(['role' => 'student']);
        $order = Order::create([
            'order_number' => 'AAR-TEST-000002',
            'user_id' => $student->id,
            'course_id' => $course->id,
            'amount' => 1000, 'discount' => 0, 'total' => 1000,
            'currency' => 'NPR', 'status' => 'pending',
            'payment_method' => 'manual',
        ]);
        $php = UploadedFile::fake()->createWithContent('receipt.php', '<?php echo 1;');
        $this->actingAs($student)
            ->post(route('orders.receipt.upload', $order), ['receipt' => $php])
            ->assertSessionHasErrors('receipt');
    }

    public function test_guest_cannot_reach_private_areas(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/teacher')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/orders')->assertRedirect(route('login'));
    }

    public function test_manifest_and_theme_color_present(): void
    {
        $this->assertFileExists(public_path('site.webmanifest'));
        $this->get('/')
            ->assertOk()
            ->assertSee('site.webmanifest', false)
            ->assertSee('theme-color', false);
    }
}

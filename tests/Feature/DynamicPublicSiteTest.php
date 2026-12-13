<?php

namespace Tests\Feature;

use App\Models\AcademicLevel;
use App\Models\Article;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Enquiry;
use App\Models\Lesson;
use App\Models\LiveClass;
use App\Models\Program;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\StudyMaterial;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Public website driven by the database (Class 8-12 + Bachelor/Master).
 */
class DynamicPublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function seedDemo(): void
    {
        $this->seed(DemoContentSeeder::class);
    }

    public function test_homepage_renders_seeded_database_content(): void
    {
        $this->seedDemo();

        $this->get('/')
            ->assertOk()
            ->assertSee('Derivative Finance') // featured real course
            ->assertSee('Production & Operation Management — MBS 2nd Semester') // featured live class
            ->assertSee('Schedule to be announced')             // null starts_at
            ->assertSee('Ram Khadka')                           // real lecturer
            ->assertSee('Old is Gold')                          // featured material
            ->assertSee('Admissions Open: BBA, BBM, BIM and MBA Online Tuition') // article
            ->assertSee('Which programs does Aarem Online Educational Academy support?') // FAQ
            ->assertSee('wa.me/9779843543297')                  // real WhatsApp from settings
            ->assertSee('https://www.facebook.com/Aarem99', false)
            ->assertSee('6,387')                                // real Facebook followers stat
            ->assertDontSee('Student name (demo)')              // no fake testimonials
            ->assertDontSee('ArramEdu')                         // old brand gone
            ->assertSee('Class 10 (SEE)')                       // school classes added
            ->assertSee('Class 12 (+2)')
            ->assertDontSee('Primary Level')                    // no Class 1-7 structure
            ->assertSee('Choose Your Program')
            ->assertSee('BBA / BBM / BIM / BBS');
    }

    public function test_homepage_empty_states_without_content(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Featured courses coming soon')
            ->assertSee('No upcoming classes scheduled yet')
            ->assertSee('Teacher profiles will be published here soon');
    }

    public function test_catalogue_filters_search_sort_and_pagination(): void
    {
        $level = AcademicLevel::create(['name' => 'Master Level', 'slug' => 'master', 'range_label' => 'MBA · MBS', 'status' => 'published']);
        $semester2 = Semester::create(['academic_level_id' => $level->id, 'name' => '2nd Semester', 'semester_number' => 2, 'slug' => 'master-semester-2', 'status' => 'published']);
        $maths = Subject::create(['name' => 'Business Mathematics', 'slug' => 'business-mathematics', 'status' => 'published']);
        $mbs = Program::create(['academic_level_id' => $level->id, 'name' => 'MBS', 'slug' => 'mbs', 'status' => 'published']);

        $cheap = Course::factory()->create(['title' => 'Alpha Maths Course', 'price' => 1000, 'discount_price' => null,
            'academic_level_id' => $level->id, 'semester_id' => $semester2->id, 'subject_id' => $maths->id, 'type' => 'live']);
        $pricey = Course::factory()->create(['title' => 'Beta Finance Course', 'price' => 5000, 'discount_price' => null,
            'type' => 'recorded']);
        $pricey->programs()->attach($mbs->id);
        $unpriced = Course::factory()->create(['title' => 'Gamma Course', 'price' => null, 'discount_price' => null]);

        // Filters
        $this->get('/courses?level=master')->assertOk()
            ->assertSee('Alpha Maths Course')->assertDontSee('Gamma Course');
        $this->get('/courses?semester=master-semester-2')->assertOk()
            ->assertSee('Alpha Maths Course')->assertDontSee('Gamma Course');
        $this->get('/courses?semester=2')->assertOk()
            ->assertSee('Alpha Maths Course')->assertDontSee('Gamma Course');
        $this->get('/courses?program=mbs')->assertOk()
            ->assertSee('Beta Finance Course')->assertDontSee('Alpha Maths Course');
        $this->get('/courses?subject=business-mathematics')->assertOk()
            ->assertSee('Alpha Maths Course')->assertDontSee('Beta Finance Course');
        $this->get('/courses?type=recorded')->assertOk()
            ->assertSee('Beta Finance Course')->assertDontSee('Alpha Maths Course');

        // Search by title and by subject name
        $this->get('/courses?q=Beta')->assertOk()
            ->assertSee('Beta Finance Course')->assertDontSee('Alpha Maths Course');
        $this->get('/courses?q=Business Mathematics')->assertOk()->assertSee('Alpha Maths Course');

        // Sorting: price ascending puts unpriced last; title A–Z
        $html = $this->get('/courses?sort=price_asc')->assertOk()->getContent();
        $this->assertTrue(strpos($html, 'Alpha Maths Course') < strpos($html, 'Beta Finance Course'));
        $this->assertTrue(strpos($html, 'Beta Finance Course') < strpos($html, 'Gamma Course'));
        $html = $this->get('/courses?sort=price_desc')->assertOk()->getContent();
        $this->assertTrue(strpos($html, 'Beta Finance Course') < strpos($html, 'Alpha Maths Course'));
        $html = $this->get('/courses?sort=title')->assertOk()->getContent();
        $this->assertTrue(strpos($html, 'Alpha Maths Course') < strpos($html, 'Beta Finance Course'));

        // Pagination preserves the query string
        Course::factory()->count(13)->create(['type' => 'live']);
        $this->get('/courses?type=live')->assertOk()->assertSee('type=live', false);
        $this->get('/courses?type=live&page=2')->assertOk();
    }

    public function test_draft_and_soft_deleted_records_are_hidden(): void
    {
        $draft = Course::factory()->create(['title' => 'Secret Draft Course', 'status' => 'draft', 'featured' => true]);
        $deleted = Course::factory()->create(['title' => 'Deleted Course', 'featured' => true]);
        $deleted->delete();
        $draftTeacher = Teacher::factory()->create(['name' => 'Hidden Teacher', 'status' => 'draft']);
        $draftArticle = Article::create(['title' => 'Hidden Article', 'slug' => 'hidden-article', 'status' => 'draft']);

        $this->get('/')->assertOk()
            ->assertDontSee('Secret Draft Course')
            ->assertDontSee('Deleted Course')
            ->assertDontSee('Hidden Teacher')
            ->assertDontSee('Hidden Article');
        $this->get('/courses')->assertOk()->assertDontSee('Secret Draft Course');
        $this->get('/courses/'.$draft->slug)->assertNotFound();
        $this->get('/teachers/'.$draftTeacher->slug)->assertNotFound();
        $this->get('/blog/hidden-article')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()
            ->assertDontSee($draft->slug)
            ->assertDontSee('hidden-article');
    }

    public function test_course_detail_hides_lesson_video_and_meeting_link(): void
    {
        $course = Course::factory()->create(['title' => 'Privacy Course', 'price' => null, 'discount_price' => null]);
        $chapter = Chapter::create(['course_id' => $course->id, 'title' => 'Chapter One', 'status' => 'published']);
        Lesson::create([
            'chapter_id' => $chapter->id, 'title' => 'Lesson One', 'status' => 'published',
            'video_url' => 'https://videos.example.com/SECRET-VIDEO',
            'notes_path' => 'lessons/SECRET-NOTES.pdf',
        ]);
        LiveClass::factory()->create([
            'course_id' => $course->id, 'title' => 'Privacy Live Class',
            'meeting_link' => 'https://meet.example.com/SECRET-MEETING',
            'starts_at' => now()->addDays(2),
        ]);

        $this->get('/courses/'.$course->slug)
            ->assertOk()
            ->assertSee('Chapter One')
            ->assertSee('Lesson One')
            ->assertSee('Privacy Live Class')
            ->assertSee('Price: to be announced')
            ->assertDontSee('SECRET-VIDEO')
            ->assertDontSee('SECRET-NOTES')
            ->assertDontSee('SECRET-MEETING');

        $this->get('/')->assertOk()->assertDontSee('SECRET-MEETING');
    }

    public function test_upcoming_excludes_past_and_null_schedule_is_announced(): void
    {
        LiveClass::factory()->create(['title' => 'Past Class', 'starts_at' => now()->subDay()]);
        LiveClass::factory()->create(['title' => 'Future Class', 'starts_at' => now()->addDays(3)]);
        LiveClass::factory()->create(['title' => 'Unscheduled Class', 'starts_at' => null]);
        LiveClass::factory()->create(['title' => 'Cancelled Class', 'status' => 'cancelled', 'starts_at' => now()->addDay()]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Past Class')
            ->assertDontSee('Cancelled Class')
            ->assertSee('Future Class')
            ->assertSee('Unscheduled Class')
            ->assertSee('Schedule to be announced')
            ->assertSee('(NPT)');
    }

    public function test_enquiry_contact_and_notify_forms_save_to_inbox(): void
    {
        $course = Course::factory()->create();
        $liveClass = LiveClass::factory()->create();

        $this->from('/courses/'.$course->slug)->post('/enquiries', [
            'name' => 'Parent One', 'phone' => '9812345678', 'email' => 'parent@example.com',
            'program_label' => 'MBS', 'semester_label' => '2nd Semester', 'message' => 'Please share details.',
            'type' => 'course', 'course_id' => $course->id,
            'subject' => 'Course enquiry: '.$course->title, 'source' => 'enquiry-modal',
        ])->assertRedirect('/courses/'.$course->slug)->assertSessionHas('success');

        $this->from('/contact')->post('/enquiries', [
            'name' => 'Parent Two', 'phone' => '9812345679', 'message' => 'Hello Aarem',
            'type' => 'contact', 'subject' => 'Contact enquiry', 'source' => 'contact-page',
        ])->assertRedirect('/contact')->assertSessionHas('success');

        $this->from('/')->post('/enquiries', [
            'name' => 'Student One', 'phone' => '9812345680',
            'type' => 'notify', 'live_class_id' => $liveClass->id,
            'subject' => 'Notify me: '.$liveClass->title, 'source' => 'enquiry-modal',
        ])->assertRedirect('/')->assertSessionHas('success');

        $this->assertDatabaseHas('enquiries', ['name' => 'Parent One', 'type' => 'course', 'course_id' => $course->id, 'status' => 'new',
            'program_label' => 'MBS', 'semester_label' => '2nd Semester']);
        $this->assertDatabaseHas('enquiries', ['name' => 'Parent Two', 'type' => 'contact', 'status' => 'new']);
        $this->assertDatabaseHas('enquiries', ['name' => 'Student One', 'type' => 'notify', 'live_class_id' => $liveClass->id, 'status' => 'new']);

        // New enquiries appear in the admin inbox.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/enquiries')
            ->assertOk()->assertSee('Parent One')->assertSee('Student One');
        $enquiry = Enquiry::where('name', 'Student One')->first();
        $this->actingAs($admin)->get('/admin/enquiries/'.$enquiry->id)
            ->assertOk()->assertSee($liveClass->title);
    }

    public function test_enquiry_validation_and_honeypot(): void
    {
        $this->from('/contact')->post('/enquiries', [
            'name' => '', 'phone' => '', 'email' => 'not-an-email', 'type' => 'contact', 'source' => 'contact-page',
        ])->assertRedirect('/contact')->assertSessionHasErrors(['name', 'phone', 'email']);
        $this->assertDatabaseCount('enquiries', 0);

        // Honeypot filled = bot: pretend success, save nothing.
        $this->from('/contact')->post('/enquiries', [
            'name' => 'Spam Bot', 'phone' => '9800000000', 'message' => 'buy stuff',
            'type' => 'contact', 'source' => 'contact-page', 'website' => 'https://spam.example.com',
        ])->assertRedirect('/contact')->assertSessionHas('success');
        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_materials_free_download_vs_gated(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('materials/notes.pdf', 'PDF-CONTENT');

        $free = StudyMaterial::create([
            'title' => 'Free Notes', 'slug' => 'free-notes', 'category' => 'notes',
            'file_path' => 'materials/notes.pdf', 'is_free' => true, 'status' => 'published',
        ]);
        $gated = StudyMaterial::create([
            'title' => 'Paid Notes', 'slug' => 'paid-notes', 'category' => 'notes',
            'file_path' => 'materials/notes.pdf', 'is_free' => false, 'status' => 'published',
        ]);
        $noFile = StudyMaterial::create([
            'title' => 'Coming Notes', 'slug' => 'coming-notes', 'category' => 'notes',
            'file_path' => null, 'is_free' => true, 'status' => 'published',
        ]);

        $this->get('/study-materials')->assertOk()
            ->assertSee('Free Notes')->assertSee('Download Free')
            ->assertSee('Paid Notes')->assertSee('Request Materials');

        $this->get('/study-materials/free-notes/download')
            ->assertOk()->assertDownload('notes.pdf');
        $this->assertSame(1, $free->fresh()->downloads);

        $this->get('/study-materials/paid-notes/download')
            ->assertRedirect(route('materials'))->assertSessionHas('error');
        $this->get('/study-materials/coming-notes/download')
            ->assertRedirect(route('materials'))->assertSessionHas('error');
        $this->assertSame(0, $gated->fresh()->downloads);
        $this->assertSame(0, $noFile->fresh()->downloads);

        // Filters
        $this->get('/study-materials?category=notes')->assertOk()->assertSee('Free Notes');
        $this->get('/study-materials?category=model-questions')->assertOk()->assertDontSee('Free Notes');
    }

    public function test_sitemap_contains_database_slugs(): void
    {
        $this->seedDemo();
        $extra = Course::factory()->create(['slug' => 'brand-new-course']);

        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('/courses/derivative-finance-bba-8th-semester', false)
            ->assertSee('/courses/brand-new-course', false)
            ->assertSee('/teachers/ram-khadka', false)
            ->assertSee('/blog/admissions-open-bba-bbm-bim-mba', false)
            ->assertSee('/levels/bachelor', false)
            ->assertSee('/levels/master', false)
            ->assertSee('/programs/bba', false)
            ->assertSee('/programs/mbs', false)
            ->assertDontSee('/classes/', false)
            ->assertDontSee('/streams/', false);
    }

    public function test_settings_change_reflects_in_footer_and_stats(): void
    {
        $this->seedDemo();
        $this->get('/')->assertOk()->assertSee('Email to be announced (placeholder)');

        Setting::set('contact_email', 'info@aarem.test', 'contact', 'Email');
        Setting::set('contact_whatsapp', '9779812345678', 'contact', 'WhatsApp number');
        Setting::set('stats_facebook_followers', '7,000', 'stats', 'Facebook Followers (stat)');

        $this->get('/')->assertOk()
            ->assertSee('info@aarem.test')
            ->assertSee('wa.me/9779812345678')
            ->assertSee('7,000');
    }

    public function test_teacher_profile_shows_courses_taught(): void
    {
        $teacher = Teacher::factory()->create(['name' => 'Profile Teacher']);
        $course = Course::factory()->create(['title' => 'Taught Course']);
        $teacher->courses()->attach($course->id);
        $draft = Course::factory()->create(['title' => 'Draft Taught Course', 'status' => 'draft']);
        $teacher->courses()->attach($draft->id);

        $this->get('/teachers/'.$teacher->slug)->assertOk()
            ->assertSee('Profile Teacher')
            ->assertSee('Taught Course')
            ->assertDontSee('Draft Taught Course');
    }
}

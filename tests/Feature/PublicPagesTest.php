<?php

namespace Tests\Feature;

use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Public frontend pages render from the database, seeded here with the
 * real Aarem content. Structure: Class 8-12 (Secondary/SEE, Higher
 * Secondary/+2) alongside Bachelor/Master degree programs.
 */
class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
    }

    public function test_homepage_shows_all_approved_sections(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('CLASS 8 TO MASTER BATCHES', false)
            ->assertSee('Admissions Open!')
            ->assertSee("Nepal's Trusted &amp; Affordable Online Academy for", false)
            ->assertSee('images/logo.svg')
            ->assertSee('images/logo-white.svg')
            ->assertSee('images/favicon.svg')
            ->assertSee('Class 8 to Master Online Tuition')
            ->assertSee('Choose Your Program')
            ->assertSee('Explore Our Popular Courses')
            ->assertSee('Featured & Upcoming Classes')
            ->assertSee('Schedule to be announced')
            ->assertSee('Frequently Asked Questions')
            // Class 8-12 (SEE & +2) sits alongside Bachelor/Master;
            // no Class 1-7 structure.
            ->assertSee('Class 10 (SEE)')
            ->assertSee('Class 12 (+2)')
            ->assertSee('Social Studies')
            ->assertDontSee('Primary Level')
            ->assertDontSee('Class 5');
    }

    public function test_public_pages_return_200(): void
    {
        $pages = [
            '/courses',
            '/courses/derivative-finance-bba-8th-semester',
            '/levels/secondary',
            '/levels/higher-secondary',
            '/levels/bachelor',
            '/levels/master',
            '/programs/class-8',
            '/programs/class-9',
            '/programs/class-10',
            '/programs/class-11',
            '/programs/class-12',
            '/courses/class-10-see-online-tuition',
            '/courses/class-12-online-tuition',
            '/programs/bba',
            '/programs/bbm',
            '/programs/bim',
            '/programs/bbs',
            '/programs/mba',
            '/programs/mbs',
            '/teachers',
            '/teachers/ram-khadka',
            '/study-materials',
            '/blog',
            '/blog/admissions-open-bba-bbm-bim-mba',
            '/about',
            '/contact',
            '/faq',
            '/login',
            '/register',
            '/privacy',
            '/terms',
            '/sitemap.xml',
        ];

        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }
    }

    public function test_course_subject_filter_works(): void
    {
        $this->get('/courses?subject=derivative-finance')
            ->assertOk()
            ->assertSee('Derivative Finance')
            ->assertDontSee('BBS 4th Year');
    }

    public function test_unknown_slugs_return_404(): void
    {
        $this->get('/courses/does-not-exist')->assertNotFound();
        $this->get('/teachers/does-not-exist')->assertNotFound();
        $this->get('/blog/does-not-exist')->assertNotFound();
        $this->get('/programs/does-not-exist')->assertNotFound();
        $this->get('/levels/does-not-exist')->assertNotFound();
    }

    public function test_legacy_school_urls_redirect(): void
    {
        // Retired slugs 301 to the catalogue; current level/program
        // slugs under the old prefixes go to their pages.
        $this->get('/classes/primary')->assertRedirect('/courses')->assertStatus(301);
        $this->get('/classes/higher-secondary')->assertRedirect('/levels/higher-secondary')->assertStatus(301);
        $this->get('/classes/secondary')->assertRedirect('/levels/secondary')->assertStatus(301);
        $this->get('/streams/science')->assertRedirect('/courses')->assertStatus(301);
        $this->get('/streams/management')->assertRedirect('/courses')->assertStatus(301);
        $this->get('/classes/bachelor')->assertRedirect('/levels/bachelor')->assertStatus(301);
        $this->get('/streams/mbs')->assertRedirect('/programs/mbs')->assertStatus(301);
    }

    public function test_program_and_semester_filters_work(): void
    {
        $this->get('/courses?program=mbs')
            ->assertOk()
            ->assertSee('Production and Operation Management')
            ->assertDontSee('derivative-finance-bba-8th-semester');
        $this->get('/courses?program=bba')
            ->assertOk()
            ->assertSee('Derivative Finance')
            ->assertSee('BBA / BBM / BIM Online Tuition');
        $this->get('/courses?semester=master-semester-2')
            ->assertOk()
            ->assertSee('Management Accounting')
            ->assertDontSee('derivative-finance-bba-8th-semester');
        $this->get('/courses?level=master')
            ->assertOk()
            ->assertSee('MBA Online Tuition')
            ->assertSee('Financial Management & Accounting') // cross-level course
            ->assertDontSee('derivative-finance-bba-8th-semester');
    }
}

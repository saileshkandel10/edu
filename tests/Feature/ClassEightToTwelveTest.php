<?php

namespace Tests\Feature;

use App\Models\AcademicLevel;
use App\Models\Course;
use App\Models\Program;
use App\Models\Subject;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Class 8-12 (Secondary/SEE + Higher Secondary/+2) alongside
 * Bachelor/Master, added 2026-12-13 at the academy's direction.
 */
class ClassEightToTwelveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoContentSeeder::class);
    }

    public function test_school_levels_programs_and_subjects_seeded(): void
    {
        $this->assertSame(
            ['secondary', 'higher-secondary', 'bachelor', 'master'],
            AcademicLevel::published()->orderBy('sort_order')->pluck('slug')->all()
        );
        // School levels have no semesters.
        foreach (['secondary', 'higher-secondary'] as $slug) {
            $level = AcademicLevel::where('slug', $slug)->firstOrFail();
            $this->assertSame(0, $level->semesters()->count(), $slug);
        }

        foreach (['class-8', 'class-9', 'class-10', 'class-11', 'class-12'] as $slug) {
            $program = Program::where('slug', $slug)->firstOrFail();
            $this->assertTrue($program->isSchool(), $slug);
            $this->get('/programs/'.$slug)->assertOk();
        }

        // Standard Nepal curriculum subjects linked per class.
        $class10 = Program::where('slug', 'class-10')->firstOrFail();
        $this->assertTrue($class10->subjects->contains('name', 'Mathematics'));
        $this->assertTrue($class10->subjects->contains('name', 'Social Studies'));
        $class12 = Program::where('slug', 'class-12')->firstOrFail();
        $this->assertTrue($class12->subjects->contains('name', 'Physics'));
        $this->assertTrue($class12->subjects->contains('name', 'Accountancy'));
        $this->assertFalse($class12->subjects->contains('name', 'Social Studies'));

        $this->get('/levels/secondary')->assertOk()->assertSee('Class 10 (SEE)');
        $this->get('/levels/higher-secondary')->assertOk()->assertSee('Class 12 (+2)');
    }

    public function test_school_courses_have_no_fake_teacher_or_price(): void
    {
        foreach (['class-8-online-tuition', 'class-9-online-tuition', 'class-10-see-online-tuition',
            'class-11-online-tuition', 'class-12-online-tuition'] as $slug) {
            $course = Course::where('slug', $slug)->firstOrFail();
            $this->assertNull($course->price, $slug);
            $this->assertNull($course->semester_id, $slug);
            $this->assertSame(0, $course->teachers()->count(), $slug.' must not be assigned to Ram Khadka');
            $this->get('/courses/'.$slug)->assertOk()->assertSee('Teacher to be announced');
        }

        // Degree courses still belong to Ram Khadka.
        $this->assertSame(1, Course::where('slug', 'derivative-finance-bba-8th-semester')
            ->firstOrFail()->teachers()->count());
    }

    public function test_catalogue_filters_include_school_classes(): void
    {
        $this->get('/courses?program=class-10')->assertOk()
            ->assertSee('Class 10 (SEE) Online Tuition')
            ->assertDontSee('derivative-finance-bba-8th-semester');
        $this->get('/courses?level=secondary')->assertOk()
            ->assertSee('Class 8 Online Tuition')
            ->assertSee('Class 10 (SEE) Online Tuition')
            ->assertDontSee('Class 12 (+2) Online Tuition');
        $this->get('/courses?level=higher-secondary')->assertOk()
            ->assertSee('Class 11 (+2) Online Tuition')
            ->assertSee('Class 12 (+2) Online Tuition');
        $this->get('/courses?subject=physics')->assertOk()
            ->assertDontSee('derivative-finance-bba-8th-semester');
        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('/programs/class-10')
            ->assertSee('/levels/secondary');
    }

    public function test_school_student_registers_without_semester_or_university(): void
    {
        $class10 = Program::where('slug', 'class-10')->firstOrFail();

        $this->post('/register', [
            'name' => 'SEE Student',
            'email' => 'see@example.com',
            'phone' => '9812345678',
            'program_id' => $class10->id,
            'password' => 'student-password',
            'password_confirmation' => 'student-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'see@example.com',
            'program_id' => $class10->id,
            'semester_number' => null,
            'university' => null,
        ]);
        $this->get('/dashboard')->assertOk()->assertSee('Class 10 (SEE)');
    }

    public function test_degree_student_still_needs_semester_and_university(): void
    {
        $bba = Program::where('slug', 'bba')->firstOrFail();

        $this->post('/register', [
            'name' => 'Degree Student',
            'email' => 'degree@example.com',
            'phone' => '9812345678',
            'program_id' => $bba->id,
            'password' => 'student-password',
            'password_confirmation' => 'student-password',
        ])->assertSessionHasErrors(['semester_number', 'university']);

        $this->assertGuest();
    }

    public function test_reseeding_is_idempotent_and_keeps_school_structure(): void
    {
        $this->seed(DemoContentSeeder::class);

        $this->assertSame(4, AcademicLevel::count());
        $this->assertSame(11, Program::count());
        $this->assertSame(13, Course::count());
        $this->assertSame(26, Subject::count());
        $this->assertDatabaseHas('settings', ['key' => 'stats_programs', 'value' => '11']);
    }
}

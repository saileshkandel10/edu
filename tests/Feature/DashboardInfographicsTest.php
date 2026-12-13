<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Premium dashboard layer: icons + infographics on real data only. */
class DashboardInfographicsTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_dashboard_shows_kpis_ring_and_status_donut(): void
    {
        $this->seed();
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::first();
        Enrolment::create([
            'user_id' => $student->id, 'course_id' => $course->id,
            'status' => 'approved', 'requested_at' => now(),
        ]);

        $this->actingAs($student)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Namaste, '.$student->name)
            ->assertSee('Enrolled Courses')
            ->assertSee('Lessons Completed')
            ->assertSee('Overall Progress')
            ->assertSee('Enrolment Status')
            ->assertSee('Upcoming Live Classes')
            ->assertDontSee('🎉');
    }

    public function test_admin_dashboard_shows_charts_and_quick_actions(): void
    {
        $this->seed();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Students')
            ->assertSee('Revenue — Last 14 Days')
            ->assertSee('New Enrolments — Last 14 Days')
            ->assertSee('Enrolment Status')
            ->assertSee('Orders by Status')
            ->assertSee('Quick Actions')
            ->assertSee('No paid orders in the last 14 days yet.');
    }

    public function test_teacher_dashboard_shows_bars_ring_and_earnings_card(): void
    {
        $this->seed();
        $teacherUser = User::factory()->create(['role' => 'teacher']);
        $teacher = Teacher::first();
        $teacher->update(['user_id' => $teacherUser->id]);

        $this->actingAs($teacherUser)->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertSee('My courses')
            ->assertSee('Students per Course')
            ->assertSee('Avg. lesson completion')
            ->assertSee('Earnings Estimate')
            ->assertSee('Revenue share not configured by academy');
    }

    public function test_icon_component_renders_inline_svg(): void
    {
        $html = view('components.icon', ['name' => 'graduation-cap'])->render();
        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString('stroke="currentColor"', $html);
    }
}

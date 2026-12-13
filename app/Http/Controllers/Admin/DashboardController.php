<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Course;
use App\Models\Enquiry;
use App\Models\Enrolment;
use App\Models\LiveClass;
use App\Models\Program;
use App\Models\StudyMaterial;
use App\Models\Teacher;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'counts' => [
                ['label' => 'Courses', 'value' => Course::count(), 'route' => 'admin.courses.index', 'icon' => '🎓'],
                ['label' => 'Programs', 'value' => Program::count(), 'route' => 'admin.programs.index', 'icon' => '🧭'],
                ['label' => 'Teachers', 'value' => Teacher::count(), 'route' => 'admin.teachers.index', 'icon' => '🧑‍🏫'],
                ['label' => 'Live Classes', 'value' => LiveClass::count(), 'route' => 'admin.live-classes.index', 'icon' => '🔴'],
                ['label' => 'Study Materials', 'value' => StudyMaterial::count(), 'route' => 'admin.materials.index', 'icon' => '📚'],
                ['label' => 'Articles', 'value' => Article::count(), 'route' => 'admin.articles.index', 'icon' => '📰'],
                ['label' => 'Pending Enrolments', 'value' => Enrolment::pending()->count(), 'route' => 'admin.enrolments.index', 'icon' => '📝'],
                ['label' => 'New Enquiries', 'value' => Enquiry::where('status', 'new')->count(), 'route' => 'admin.enquiries.index', 'icon' => '✉️'],
            ],
            'recentEnquiries' => Enquiry::latest()->limit(6)->get(),
            'pendingEnrolments' => Enrolment::pending()
                ->with(['user:id,name,program_id,semester_number', 'user.program:id,name', 'course:id,title'])
                ->latest('requested_at')->limit(6)->get(),
            'upcomingClasses' => LiveClass::where('status', 'scheduled')
                ->orderByRaw('starts_at is null')->orderBy('starts_at')->orderBy('sort_order')
                ->limit(5)->get(),
        ]);
    }
}

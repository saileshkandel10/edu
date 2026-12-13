<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Course;
use App\Models\Enquiry;
use App\Models\Enrolment;
use App\Models\LiveClass;
use App\Models\Order;
use App\Models\Program;
use App\Models\StudyMaterial;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $pendingEnrolments = Enrolment::pending()->count();
        $newEnquiries = Enquiry::where('status', 'new')->count();
        $pendingVerification = Order::where('status', 'pending_verification')->count();

        // 14-day daily series (real rows only; zero days stay zero).
        $days = collect(range(13, 0))->map(fn ($i) => today()->subDays($i));
        $revenueByDay = Order::where('status', 'paid')
            ->where('paid_at', '>=', $days->first()->copy()->startOfDay())
            ->get(['total', 'paid_at'])
            ->groupBy(fn (Order $o) => $o->paid_at->format('Y-m-d'))
            ->map(fn ($orders) => (float) $orders->sum('total'));
        $enrolmentsByDay = Enrolment::where('created_at', '>=', $days->first()->copy()->startOfDay())
            ->get(['created_at'])
            ->groupBy(fn (Enrolment $e) => $e->created_at->format('Y-m-d'))
            ->map(fn ($rows) => $rows->count());
        $series = fn ($byDay) => $days->map(fn (Carbon $d) => [
            'label' => $d->format('d M'),
            'value' => (float) ($byDay[$d->format('Y-m-d')] ?? 0),
        ])->all();
        $revenueSeries = $series($revenueByDay);
        $enrolmentSeries = $series($enrolmentsByDay);

        // Week-over-week enrolment context (real comparison, no faking).
        $thisWeek = Enrolment::where('created_at', '>=', now()->subDays(7))->count();
        $lastWeek = Enrolment::whereBetween('created_at', [now()->subDays(14), now()->subDays(7)])->count();

        $statusColors = ['approved' => '#16a34a', 'completed' => '#2E6ACC', 'pending' => '#FF6D0A', 'rejected' => '#dc2626', 'cancelled' => '#cbd5e1'];
        $enrolmentStatusCounts = Enrolment::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $statusMix = collect($statusColors)
            ->map(fn ($color, $status) => [
                'label' => ucfirst($status),
                'value' => (int) ($enrolmentStatusCounts[$status] ?? 0),
                'color' => $color,
            ])
            ->filter(fn ($s) => $s['value'] > 0)->values()->all();

        $orderBars = Order::selectRaw('status, count(*) as total')->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total, $status) => [
                'label' => ucfirst(str_replace('_', ' ', $status)),
                'value' => (int) $total,
            ])
            ->sortByDesc('value')->values()->all();

        return view('admin.dashboard', [
            'kpis' => [
                ['label' => 'Students', 'value' => User::where('role', 'student')->count(), 'route' => 'admin.students.index',
                    'icon' => 'users', 'tone' => 'primary',
                    'sub' => $thisWeek.' enrolment'.($thisWeek === 1 ? '' : 's').' in last 7 days'],
                ['label' => 'Pending Enrolments', 'value' => $pendingEnrolments, 'route' => 'admin.enrolments.index',
                    'icon' => 'clipboard', 'tone' => 'accent',
                    'sub' => $pendingEnrolments > 0 ? 'Waiting for your review' : 'All caught up'],
                ['label' => 'New Enquiries', 'value' => $newEnquiries, 'route' => 'admin.enquiries.index',
                    'icon' => 'inbox', 'tone' => 'secondary',
                    'sub' => $newEnquiries > 0 ? 'Unread messages' : 'Inbox clear'],
                ['label' => 'Receipts to verify', 'value' => $pendingVerification, 'route' => 'admin.orders.index',
                    'icon' => 'receipt', 'tone' => 'dark',
                    'sub' => $pendingVerification > 0 ? 'Manual payments waiting' : 'Nothing to verify'],
            ],
            'counts' => [
                ['label' => 'Courses', 'value' => Course::count(), 'route' => 'admin.courses.index', 'icon' => 'graduation-cap', 'tone' => 'primary'],
                ['label' => 'Programs', 'value' => Program::count(), 'route' => 'admin.programs.index', 'icon' => 'compass', 'tone' => 'secondary'],
                ['label' => 'Teachers', 'value' => Teacher::count(), 'route' => 'admin.teachers.index', 'icon' => 'user', 'tone' => 'dark'],
                ['label' => 'Live Classes', 'value' => LiveClass::count(), 'route' => 'admin.live-classes.index', 'icon' => 'radio', 'tone' => 'accent'],
                ['label' => 'Study Materials', 'value' => StudyMaterial::count(), 'route' => 'admin.materials.index', 'icon' => 'book-open', 'tone' => 'primary'],
                ['label' => 'Articles', 'value' => Article::count(), 'route' => 'admin.articles.index', 'icon' => 'newspaper', 'tone' => 'secondary'],
            ],
            'recentEnquiries' => Enquiry::latest()->limit(6)->get(),
            'pendingEnrolments' => Enrolment::pending()
                ->with(['user:id,name,program_id,semester_number', 'user.program:id,name', 'course:id,title'])
                ->latest('requested_at')->limit(6)->get(),
            'revenue' => [
                'today' => (float) Order::where('status', 'paid')->whereDate('paid_at', today())->sum('total'),
                'month' => (float) Order::where('status', 'paid')
                    ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total'),
                'total' => (float) Order::where('status', 'paid')->sum('total'),
                'pendingVerification' => $pendingVerification,
            ],
            'revenueSeries' => $revenueSeries,
            'enrolmentSeries' => $enrolmentSeries,
            'revenueSpark' => collect($revenueSeries)->pluck('value')->all(),
            'enrolmentDelta' => $thisWeek - $lastWeek,
            'statusMix' => $statusMix,
            'orderBars' => $orderBars,
            'upcomingClasses' => LiveClass::where('status', 'scheduled')
                ->orderByRaw('starts_at is null')->orderBy('starts_at')->orderBy('sort_order')
                ->limit(5)->get(),
        ]);
    }
}

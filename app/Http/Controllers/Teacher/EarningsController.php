<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\TeacherAccess;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Batch 8 — teacher earnings estimate (record-only, no payouts).
 * Estimate = paid order totals for the teacher's courses × admin-set
 * revenue_share_percent. Refunded orders are excluded (status paid
 * only). If a course has several teachers, each sees the same course
 * total × their own % — the academy settles splits outside the system.
 */
class EarningsController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = TeacherAccess::profile($request->user());
        $courseIds = TeacherAccess::courseIds($teacher);
        $share = $teacher->revenue_share_percent === null
            ? null : (float) $teacher->revenue_share_percent;

        $paid = Order::whereIn('course_id', $courseIds)->where('status', 'paid')
            ->with('course:id,title')->latest('paid_at')->get();

        $gross = (float) $paid->sum('total');
        $estimate = $share === null ? null : round($gross * $share / 100, 2);

        $monthly = $paid->groupBy(fn (Order $o) => ($o->paid_at ?? $o->created_at)->format('Y-m'))
            ->map(fn ($orders, $month) => [
                'month' => $month,
                'orders' => $orders->count(),
                'gross' => (float) $orders->sum('total'),
                'estimate' => $share === null ? null : round((float) $orders->sum('total') * $share / 100, 2),
            ])->sortKeysDesc()->values();

        $byCourse = $paid->groupBy('course_id')->map(fn ($orders) => [
            'course' => $orders->first()->course?->title ?? 'Course',
            'orders' => $orders->count(),
            'gross' => (float) $orders->sum('total'),
            'estimate' => $share === null ? null : round((float) $orders->sum('total') * $share / 100, 2),
        ])->sortByDesc('gross')->values();

        return view('teacher.earnings', [
            'teacher' => $teacher, 'share' => $share, 'paid' => $paid->take(20),
            'gross' => $gross, 'estimate' => $estimate,
            'monthly' => $monthly, 'byCourse' => $byCourse,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin view of registered students. Passwords are never shown. */
class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $students = User::where('role', 'student')
            ->with('program:id,name')
            ->withCount('enrolments')
            ->when($request->filled('program_id'), fn ($q) => $q->where('program_id', $request->integer('program_id')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)->orWhere('phone', 'like', $term));
            })
            ->latest()->paginate(20)->withQueryString();

        return view('admin.students.index', [
            'students' => $students,
            'programs' => Program::orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    public function show(User $student): View
    {
        abort_unless($student->isStudent(), 404);
        $student->load('program.academicLevel');
        $enrolments = $student->enrolments()->with('course:id,title,slug')->get();

        return view('admin.students.show', compact('student', 'enrolments'));
    }
}

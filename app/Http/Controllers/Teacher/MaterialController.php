<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\StudyMaterial;
use App\Support\TeacherAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Batch 8 — teacher's own study materials.
 * Public rules preserved: only published + free materials with a file
 * or external URL download publicly (Batch 3); teacher materials start
 * as draft unless the teacher publishes them.
 */
class MaterialController extends Controller
{
    public const CATEGORIES = [
        'notes' => 'Chapter-wise Notes',
        'model-questions' => 'Model Questions',
        'previous-year' => 'Previous Year Questions',
        'syllabus' => 'Syllabus & Worksheets',
        'worksheet' => 'Worksheets',
        'other' => 'Other',
    ];

    public function index(Request $request): View
    {
        $teacher = TeacherAccess::profile($request->user());
        $materials = StudyMaterial::where('teacher_id', $teacher->id)
            ->with('course:id,title')->latest()->paginate(20);

        return view('teacher.materials.index', compact('teacher', 'materials'));
    }

    public function create(Request $request): View
    {
        $teacher = TeacherAccess::profile($request->user());

        return view('teacher.materials.form', [
            'teacher' => $teacher, 'material' => null,
            'courses' => TeacherAccess::courses($teacher),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        $data = $this->validated($request, $teacher);
        StudyMaterial::create([
            ...$data,
            'teacher_id' => $teacher->id,
            'slug' => $this->uniqueSlug($data['title']),
        ]);

        return redirect()->route('teacher.materials.index')->with('success', 'Study material saved.');
    }

    public function edit(Request $request, StudyMaterial $material): View
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertMaterial($teacher, $material);

        return view('teacher.materials.form', [
            'teacher' => $teacher, 'material' => $material,
            'courses' => TeacherAccess::courses($teacher),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function update(Request $request, StudyMaterial $material): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertMaterial($teacher, $material);
        $material->update($this->validated($request, $teacher, $material));

        return redirect()->route('teacher.materials.index')->with('success', 'Study material saved.');
    }

    public function destroy(Request $request, StudyMaterial $material): RedirectResponse
    {
        $teacher = TeacherAccess::profile($request->user());
        TeacherAccess::assertMaterial($teacher, $material);
        if ($material->file_path && Storage::disk('public')->exists($material->file_path)) {
            Storage::disk('public')->delete($material->file_path);
        }
        $material->delete();

        return back()->with('success', 'Study material deleted.');
    }

    private function validated(Request $request, $teacher, ?StudyMaterial $existing = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'course_id' => ['nullable', Rule::in(TeacherAccess::courseIds($teacher))],
            'label' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'external_url' => ['nullable', 'url', 'max:500'],
            'is_free' => ['nullable', 'boolean'],
            'status' => ['required', 'in:published,draft,archived'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
        ]);
        $data['is_free'] = $request->boolean('is_free');

        if ($request->hasFile('file')) {
            // Same public-disk folder as admin materials; download is
            // gated by published+free in the public controller.
            $data['file_path'] = $request->file('file')->store('materials', 'public');
            if ($existing?->file_path && Storage::disk('public')->exists($existing->file_path)) {
                Storage::disk('public')->delete($existing->file_path);
            }
        }
        unset($data['file']);

        // Inherit program/semester/subject from the linked course.
        if (! empty($data['course_id'])) {
            $course = $teacher->courses()->find($data['course_id']);
            $data['program_id'] = $course?->programs()->first()?->id;
            $data['semester_id'] = $course?->semester_id;
            $data['subject_id'] = $course?->subject_id;
            $data['academic_level_id'] = $course?->academic_level_id;
        }

        return $data;
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'material';
        $slug = $base;
        $suffix = 2;
        while (StudyMaterial::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}

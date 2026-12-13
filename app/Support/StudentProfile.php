<?php

namespace App\Support;

use App\Models\Program;
use App\Models\User;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Shared validation for student registration and profile editing.
 * Degree programs (Bachelor/Master) require a semester (Bachelor
 * 1-8, Master 1-4) and a university. School programs (Class 8-12)
 * have neither — the class itself is the program.
 */
class StudentProfile
{
    /** Published programs with level, for selects. */
    public static function programs()
    {
        return Program::published()->with('academicLevel:id,slug,name')
            ->orderBy('sort_order')->orderBy('id')->get();
    }

    /** Program chosen in the current request, with its level. */
    public static function requestedProgram(): ?Program
    {
        return Program::with('academicLevel:id,slug')
            ->find(request()->integer('program_id'));
    }

    /** True when the chosen program is Class 8-12. */
    public static function isSchool(?Program $program): bool
    {
        return $program?->isSchool() ?? false;
    }

    /** Max semester for a program (Bachelor 8, Master 4, school 0). */
    public static function maxSemester(?Program $program): int
    {
        if (self::isSchool($program)) {
            return 0;
        }

        return $program?->academicLevel?->slug === 'master' ? 4 : 8;
    }

    /**
     * Rules for program/semester/university/phone.
     *
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:30', 'regex:/^[+0-9][0-9\s\-]{6,}$/'],
            'program_id' => ['required', 'integer', Rule::exists('programs', 'id')->where('status', 'published')],
            'semester_number' => [
                Rule::requiredIf(fn () => ! self::isSchool(self::requestedProgram())),
                'nullable', 'integer', 'min:1', 'max:8',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $program = self::requestedProgram();
                    if (self::isSchool($program)) {
                        if (filled($value)) {
                            $fail('Semester does not apply to Class 8–12 programs.');
                        }

                        return;
                    }
                    $max = self::maxSemester($program);
                    if ((int) $value > $max) {
                        $fail('Semester must be between 1 and '.$max.' for the selected program.');
                    }
                }],
            'university' => [
                Rule::requiredIf(fn () => ! self::isSchool(self::requestedProgram())),
                'nullable', Rule::in(User::UNIVERSITIES),
            ],
        ];
    }

    /**
     * Normalise validated data before saving: school students store
     * null semester/university even if the form sent values.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public static function normalize(array $validated): array
    {
        $program = isset($validated['program_id'])
            ? Program::with('academicLevel:id,slug')->find($validated['program_id'])
            : null;

        if (self::isSchool($program)) {
            $validated['semester_number'] = null;
            $validated['university'] = null;
        }

        return $validated;
    }

    /** True only when a real mail transport (SMTP etc.) is configured. */
    public static function mailConfigured(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null, ''], true);
    }
}

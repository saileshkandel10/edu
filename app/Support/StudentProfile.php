<?php

namespace App\Support;

use App\Models\Program;
use App\Models\User;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Shared validation for student registration and profile editing.
 * Semester range depends on the chosen program's degree level:
 * Bachelor 1-8, Master 1-4.
 */
class StudentProfile
{
    /** Published programs with level, for selects. */
    public static function programs()
    {
        return Program::published()->with('academicLevel:id,slug,name')
            ->orderBy('sort_order')->orderBy('id')->get();
    }

    /** Max semester for a program (Bachelor 8, Master 4). */
    public static function maxSemester(?Program $program): int
    {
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
            'semester_number' => ['required', 'integer', 'min:1', 'max:8',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $program = Program::with('academicLevel:id,slug')
                        ->find(request()->integer('program_id'));
                    $max = self::maxSemester($program);
                    if ((int) $value > $max) {
                        $fail('Semester must be between 1 and '.$max.' for the selected program.');
                    }
                }],
            'university' => ['required', Rule::in(User::UNIVERSITIES)],
        ];
    }

    /** True only when a real mail transport (SMTP etc.) is configured. */
    public static function mailConfigured(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null, ''], true);
    }
}

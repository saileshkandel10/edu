<?php
namespace Database\Factories;
use App\Models\ClassAttendance;
use App\Models\LiveClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<ClassAttendance> */
class ClassAttendanceFactory extends Factory
{
    protected $model = ClassAttendance::class;
    public function definition(): array
    {
        return [
            'live_class_id' => LiveClass::factory(),
            'user_id' => User::factory(),
            'joined_at' => now(),
        ];
    }
}

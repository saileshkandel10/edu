<?php
namespace Database\Factories;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Teacher> */
class TeacherFactory extends Factory
{
    protected $model = Teacher::class;
    public function definition(): array
    {
        $name = fake()->unique()->name();
        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'qualification' => 'Qualification (placeholder)',
            'experience' => 'Experience (placeholder)',
            'status' => 'published',
        ];
    }
}

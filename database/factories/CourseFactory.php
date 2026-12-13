<?php
namespace Database\Factories;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Course> */
class CourseFactory extends Factory
{
    protected $model = Course::class;
    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);
        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'description' => fake()->paragraph(),
            'type' => fake()->randomElement(['live', 'recorded', 'both']),
            'price' => fake()->randomFloat(2, 500, 5000),
            'featured' => false,
            'status' => 'published',
        ];
    }
}

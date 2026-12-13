<?php
namespace Database\Factories;
use App\Models\Chapter;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Chapter> */
class ChapterFactory extends Factory
{
    protected $model = Chapter::class;
    public function definition(): array
    {
        $title = fake()->sentence(3);
        return ['course_id' => Course::factory(), 'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'sort_order' => 1, 'status' => 'published'];
    }
}

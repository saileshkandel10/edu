<?php
namespace Database\Factories;
use App\Models\Chapter;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Lesson> */
class LessonFactory extends Factory
{
    protected $model = Lesson::class;
    public function definition(): array
    {
        $title = fake()->sentence(4);
        return ['chapter_id' => Chapter::factory(), 'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'duration_minutes' => 30, 'is_free_preview' => false,
            'sort_order' => 1, 'status' => 'published'];
    }
    public function preview(): static
    {
        return $this->state(fn () => ['is_free_preview' => true]);
    }
}

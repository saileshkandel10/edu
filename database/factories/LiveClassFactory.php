<?php
namespace Database\Factories;
use App\Models\LiveClass;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<LiveClass> */
class LiveClassFactory extends Factory
{
    protected $model = LiveClass::class;
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'topic' => 'Topic to be announced',
            'starts_at' => null,
            'duration_minutes' => 60,
            'featured' => false,
            'status' => 'scheduled',
        ];
    }
}

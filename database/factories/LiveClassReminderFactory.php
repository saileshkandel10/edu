<?php
namespace Database\Factories;
use App\Models\LiveClass;
use App\Models\LiveClassReminder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<LiveClassReminder> */
class LiveClassReminderFactory extends Factory
{
    protected $model = LiveClassReminder::class;
    public function definition(): array
    {
        return [
            'live_class_id' => LiveClass::factory(),
            'user_id' => User::factory(),
            'sent_at' => now(),
        ];
    }
}

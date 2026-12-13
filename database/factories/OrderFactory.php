<?php
namespace Database\Factories;
use App\Models\Course;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    protected $model = Order::class;
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'course_id' => Course::factory(),
            'amount' => 1000,
            'discount' => 0,
            'total' => 1000,
            'currency' => 'NPR',
            'status' => 'pending',
            'payment_method' => 'manual',
        ];
    }
    public function paid(): static
    {
        return $this->state(fn () => ['status' => 'paid', 'paid_at' => now()]);
    }
}

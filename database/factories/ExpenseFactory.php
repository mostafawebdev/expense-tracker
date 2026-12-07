<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Expense> */
class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    public function definition(): array
    {
        $net = $this->faker->numberBetween(4_000, 320_000);

        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'spent_on' => now()->subDays($this->faker->numberBetween(0, 80))->toDateString(),
            'vendor' => $this->faker->company(),
            'description' => $this->faker->optional()->sentence(4),
            'amount_cents' => $net,
            'vat_cents' => (int) round($net * 0.14),
            'currency' => 'EGP',
            'payment_method' => $this->faker->randomElement(Expense::PAYMENT_METHODS),
        ];
    }

    public function withoutVat(): static
    {
        return $this->state(fn () => ['vat_cents' => 0]);
    }
}

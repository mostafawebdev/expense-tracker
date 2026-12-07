<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        return [
            'name' => ucfirst($this->faker->unique()->word()).' '.$this->faker->randomElement(['costs', 'spend', 'bills']),
            'colour' => $this->faker->randomElement(['#0f766e', '#7c3aed', '#b45309', '#1d4ed8', '#be123c']),
            'position' => 0,
        ];
    }
}

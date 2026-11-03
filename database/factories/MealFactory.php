<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Meal;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Meal> */
final class MealFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->randomElement(['Pasta pesto', 'Rijstschotel', 'Tacoavond', 'Groentecurry']);

        return [
            'name' => $name,
            'products' => [
                ['product_id' => '507f1f77bcf86cd799439031', 'name' => 'Tomaten', 'amount' => 400.0, 'unit' => 'g'],
                ['product_id' => '507f1f77bcf86cd799439032', 'name' => 'Uien', 'amount' => 150.0, 'unit' => 'g'],
            ],
        ];
    }
}

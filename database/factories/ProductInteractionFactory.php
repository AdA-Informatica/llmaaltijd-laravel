<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ProductInteractionType;
use App\Models\ProductInteraction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductInteraction> */
final class ProductInteractionFactory extends Factory
{
    protected $model = ProductInteraction::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => fake()->randomElement(ProductInteractionType::cases()),
            'barcode' => fake()->ean13(),
            'source_barcode' => fake()->ean13(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Models\WeekMenu;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WeekMenu> */
final class WeekMenuFactory extends Factory
{
    protected $model = WeekMenu::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $weekStart = now()->startOfWeek(CarbonInterface::MONDAY);

        return [
            'user_id' => User::factory(),
            'week_start' => $weekStart->toDateString(),
            'prep_date' => $weekStart->copy()->subDay()->toDateString(),
            'entries' => [[
                'date' => $weekStart->toDateString(),
                'meal_id' => '507f1f77bcf86cd799439011',
                'name' => 'Groentecurry',
                'servings' => 2,
                'recipe_servings' => 4,
                'ingredients' => [['label' => 'Tomaten', 'quantity' => 400.0, 'unit' => 'g']],
            ]],
        ];
    }
}

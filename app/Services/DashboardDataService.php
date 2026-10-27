<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PrepDay;
use App\Models\Meal;
use App\Models\User;

final class DashboardDataService
{

    public function buildFor(User $user): array
    {
        $userMeals = $user->meals()->get();

        $hour = now()->hour;

        $greeting = match(true) {
            $hour >= 6 && $hour < 12 => 'Goedemorgen',
            $hour >= 12 && $hour < 18 => 'Goedemiddag',
            $hour >= 18 && $hour < 24 => 'Goedeavond',
            default => 'Goedenacht'
        };

        $plannedMeals = $userMeals
            ->filter(fn (Meal $meal): bool => $meal->prep_day instanceof PrepDay);

        $mealsByDay = $plannedMeals->groupBy(
            fn (Meal $meal): string => $meal->prep_day->value
        );

        $recentMeals = $userMeals
            ->sortByDesc('created_at')
            ->take(3)
            ->values();

        $uniqueIngredientCount = $plannedMeals
            ->flatMap(
                fn (Meal $meal): array => array_column(
                    $meal->ingredients ?? [],
                    'label'
                ),
            )
            ->map(fn (mixed $label): string => mb_strtolower(trim((string) $label)))
            ->filter(fn (string $label): bool => $label !== '')
            ->unique()
            ->count();

        return [
            'greeting' => $greeting,
            'meals' => $recentMeals,
            'mealsByDay' => $mealsByDay,
            'prepDays' => PrepDay::cases(),
            'plannedMealCount' => $plannedMeals->count(),
            'totalServings' => (int) $plannedMeals->sum('servings'),
            'uniqueIngredientCount' => $uniqueIngredientCount
        ];
    }

}

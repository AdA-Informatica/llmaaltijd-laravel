<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PrepDay;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class DashboardDataService
{
    public function buildFor(User $user): array
    {
        $userMeals = $user->meals()->get();

        $hour = now()->hour;

        $greeting = match (true) {
            $hour >= 6 && $hour < 12 => 'Goedemorgen',
            $hour >= 12 && $hour < 18 => 'Goedemiddag',
            $hour >= 18 && $hour < 24 => 'Goedeavond',
            default => 'Goedenacht'
        };

        $week = $user->weekMenus()
            ->where('week_start', now()->startOfWeek(CarbonInterface::MONDAY)->toDateString())
            ->first();
        $plannedMeals = collect($week?->entries ?? []);
        $mealsByDay = $plannedMeals->groupBy(
            fn (array $entry): string => CarbonImmutable::parse($entry['date'])->format('l')
        );

        $recentMeals = $userMeals
            ->sortByDesc('created_at')
            ->take(3)
            ->values();

        $uniqueIngredientCount = $plannedMeals
            ->flatMap(
                fn (array $entry): array => array_column(
                    $entry['ingredients'],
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
            'uniqueIngredientCount' => $uniqueIngredientCount,
        ];
    }
}

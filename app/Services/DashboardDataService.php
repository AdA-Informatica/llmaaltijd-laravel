<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Models\WeekMenu;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class DashboardDataService
{
    public function buildFor(User $user): array
    {
        $hour = now()->hour;

        $greeting = match (true) {
            $hour >= 6 && $hour < 12 => 'Goedemorgen',
            $hour >= 12 && $hour < 18 => 'Goedemiddag',
            $hour >= 18 && $hour < 24 => 'Goedeavond',
            default => 'Goedenacht'
        };

        $today = CarbonImmutable::now()->locale('nl')->startOfDay();
        $weekStart = $today->startOfWeek(CarbonInterface::MONDAY);
        $week = $user->weekMenus()
            ->where('week_start', $weekStart->toDateString())
            ->first();
        $plannedMeals = collect($week?->entries ?? []);
        $mealsByDay = $plannedMeals->groupBy(
            fn (array $entry): string => CarbonImmutable::parse($entry['date'])->format('l')
        );

        $recentMeals = $user->meals()
            ->latest()
            ->take(3)
            ->get();

        $uniqueIngredientCount = $plannedMeals
            ->flatMap(
                fn (array $entry): array => array_column(
                    $entry['products'],
                    'name',
                ),
            )
            ->map(fn (mixed $label): string => mb_strtolower(trim((string) $label)))
            ->filter(fn (string $label): bool => $label !== '')
            ->unique()
            ->count();

        return [
            'greeting' => $greeting,
            'today' => $today,
            'week' => $week,
            'weekDays' => collect(range(0, 6))->map(fn (int $offset): array => [
                'date' => $weekStart->addDays($offset),
                'meals' => $mealsByDay->get($weekStart->addDays($offset)->format('l'), collect())->pluck('name')->all(),
            ])->all(),
            'todayMeals' => $week instanceof WeekMenu ? $week->mealsForDate($today->toDateString()) : collect(),
            'isPrepDay' => $week?->prep_date === $today->toDateString(),
            'meals' => $recentMeals,
            'mealsByDay' => $mealsByDay,
            'plannedMealCount' => $plannedMeals->count(),
            'totalServings' => (int) $plannedMeals->sum('servings'),
            'uniqueIngredientCount' => $uniqueIngredientCount,
        ];
    }
}

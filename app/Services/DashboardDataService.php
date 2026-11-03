<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Nutriments;
use App\Models\Meal;
use App\Models\Product;
use App\Models\User;
use App\Models\WeekMenu;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class DashboardDataService
{
    /** Nutriments summarised per portion on the dashboard. */
    private const array PORTION_NUTRIMENTS = [Nutriments::Energy, Nutriments::Protein, Nutriments::Carbohydrates, Nutriments::Fat];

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
        $nextWeekStart = $weekStart->addWeek();
        $week = $this->menuForWeek($user, $weekStart);
        $plannedDates = collect($week?->entries ?? [])->pluck('date')->unique();

        return [
            'greeting' => $greeting,
            'today' => $today,
            'weekStart' => $weekStart,
            'week' => $week,
            'plannedDayCount' => $plannedDates->count(),
            'openDays' => collect(range(0, 6))
                ->map(fn (int $offset): CarbonImmutable => $weekStart->addDays($offset))
                ->filter(fn (CarbonImmutable $day): bool => $day->gte($today) && ! $plannedDates->contains($day->toDateString()))
                ->values(),
            'nextWeekStart' => $nextWeekStart,
            'nextWeek' => $this->menuForWeek($user, $nextWeekStart),
            'nextPrep' => $this->nextPrep($user, $today),
            'portionNutriments' => $this->portionNutriments($user, $week),
            'prepScore' => $this->averagePrepScore($week),
        ];
    }

    private function menuForWeek(User $user, CarbonImmutable $weekStart): ?WeekMenu
    {
        return $user->weekMenus()->where('week_start', $weekStart->toDateString())->first();
    }

    /**
     * The first prep day from today on, with every week menu prepared that day.
     *
     * @return array{date: CarbonImmutable, daysUntil: int, menus: Collection<int, array{menu: WeekMenu, weekStart: CarbonImmutable, meals: Collection<int, array{name: string, servings: int}>}>, servings: int}|null
     */
    private function nextPrep(User $user, CarbonImmutable $today): ?array
    {
        $firstMenu = $user->weekMenus()
            ->where('prep_date', '>=', $today->toDateString())
            ->orderBy('prep_date')
            ->first();

        if (! $firstMenu instanceof WeekMenu) {
            return null;
        }

        $prepDate = CarbonImmutable::parse($firstMenu->prep_date)->locale('nl');
        $menus = $user->weekMenus()
            ->where('prep_date', $firstMenu->prep_date)
            ->orderBy('week_start')
            ->get()
            ->map(fn (WeekMenu $menu): array => [
                'menu' => $menu,
                'weekStart' => CarbonImmutable::parse($menu->week_start),
                'meals' => collect($menu->entries)
                    ->groupBy('meal_id')
                    ->map(fn (Collection $entries): array => [
                        'name' => $entries->first()['name'],
                        'servings' => (int) $entries->sum('servings'),
                    ])
                    ->values(),
            ]);

        return [
            'date' => $prepDate,
            'daysUntil' => (int) $today->diffInDays($prepDate),
            'menus' => $menus,
            'servings' => (int) $menus->sum(fn (array $menu): int => $menu['meals']->sum('servings')),
        ];
    }

    /**
     * Nutriments of one portion, averaged over every planned portion of the week.
     *
     * @return array<string, array{value: float, unit: string, estimated: bool}>
     */
    private function portionNutriments(User $user, ?WeekMenu $week): array
    {
        $entries = collect($week?->entries ?? []);
        $meals = $user->meals()
            ->whereIn('id', $entries->pluck('meal_id')->unique()->values()->all())
            ->get()
            ->keyBy(fn (Meal $meal): string => (string) $meal->getKey());
        $averages = [];

        foreach (self::PORTION_NUTRIMENTS as $nutriment) {
            $total = 0.0;
            $portions = 0;
            $unit = $nutriment === Nutriments::Energy ? 'kcal' : 'g';
            $estimated = false;

            foreach ($entries as $entry) {
                $value = $meals->get($entry['meal_id'])?->nutriments[$nutriment->value] ?? null;

                if (! is_array($value) || ! is_numeric($value['value'] ?? null)) {
                    continue;
                }

                $total += (float) $value['value'] * $entry['servings'];
                $portions += $entry['servings'];
                $unit = $value['unit'] ?? $unit;
                $estimated = $estimated || ($value['estimated'] ?? false);
            }

            if ($portions > 0) {
                $averages[$nutriment->value] = ['value' => $total / $portions, 'unit' => $unit, 'estimated' => $estimated];
            }
        }

        return $averages;
    }

    /**
     * The mean Prep-score of the distinct products in the week's meals.
     */
    private function averagePrepScore(?WeekMenu $week): ?int
    {
        $productIds = collect($week?->entries ?? [])
            ->flatMap(fn (array $entry): array => array_column($entry['products'], 'product_id'))
            ->unique()
            ->values()
            ->all();

        if ($productIds === []) {
            return null;
        }

        $scores = Product::query()
            ->whereIn('id', $productIds)
            ->get()
            ->map(fn (Product $product): mixed => $product->prep_score['total'] ?? null)
            ->filter(fn (mixed $score): bool => is_numeric($score));

        return $scores->isEmpty() ? null : (int) round($scores->avg());
    }
}

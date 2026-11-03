<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProductInteractionType;
use App\Models\Meal;
use App\Models\Product;
use App\Models\User;
use App\Models\WeekMenu;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use MongoDB\Driver\Exception\BulkWriteException;

final readonly class WeekMenuService
{
    /** @param array{week_start: string, prep_date: string, entries: list<array{day: int|string, meal_id: string, servings: int|string}>} $attributes */
    public function save(User $user, array $attributes, ?WeekMenu $week = null): WeekMenu
    {
        $meals = $user->meals()->whereIn('id', array_column($attributes['entries'], 'meal_id'))->get()
            ->keyBy(fn (Meal $meal): string => (string) $meal->getKey());
        $weekStart = CarbonImmutable::parse($attributes['week_start']);
        $entries = collect($attributes['entries'])->sortBy('day')->map(function (array $entry) use ($meals, $weekStart): array {
            $meal = $meals->get($entry['meal_id']);

            if (! $meal instanceof Meal) {
                throw ValidationException::withMessages(['entries' => __('messages.week_menus.validation.meal_unavailable')]);
            }

            return [
                'date' => $weekStart->addDays((int) $entry['day'] - 1)->toDateString(),
                'meal_id' => (string) $meal->getKey(),
                'name' => $meal->name,
                'servings' => (int) $entry['servings'],
                'products' => $meal->products ?? [],
            ];
        })->values()->all();

        $week ??= $user->weekMenus()->make();
        $week->fill(['week_start' => $attributes['week_start'], 'prep_date' => $attributes['prep_date'], 'entries' => $entries]);

        try {
            $week->save();
        } catch (BulkWriteException $exception) {
            if ($exception->getCode() !== 11000) {
                throw $exception;
            }

            throw ValidationException::withMessages(['week_start' => __('messages.week_menus.validation.duplicate')]);
        }

        $productIds = collect($entries)->flatMap(fn (array $entry): array => array_column($entry['products'], 'product_id'))->unique()->values()->all();

        foreach (Product::query()->whereIn('id', $productIds)->pluck('barcode') as $barcode) {
            $user->recordInteraction(ProductInteractionType::MealPlanned, (string) $barcode);
        }

        return $week;
    }
}

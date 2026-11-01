<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\WeekMenuFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use MongoDB\Laravel\Eloquent\Model;

#[Connection('mongodb')]
#[Table('week_menus')]
#[UseFactory(WeekMenuFactory::class)]
final class WeekMenu extends Model
{
    /** @use HasFactory<WeekMenuFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return Collection<int, array{meal_id: string, name: string, servings: int, ingredients: list<array{label: string, quantity: float, unit: string}>}>
     */
    public function mealsForDate(string $date): Collection
    {
        return collect($this->entries)
            ->where('date', $date)
            ->map(fn (array $entry): array => [
                'meal_id' => $entry['meal_id'],
                'name' => $entry['name'],
                'servings' => $entry['servings'],
                'ingredients' => array_map(fn (array $ingredient): array => [
                    'label' => $ingredient['label'],
                    'quantity' => round($ingredient['quantity'] * $entry['servings'] / $entry['recipe_servings'], 2),
                    'unit' => $ingredient['unit'],
                ], $entry['ingredients']),
            ])->values();
    }

    protected function casts(): array
    {
        return ['entries' => 'array'];
    }
}

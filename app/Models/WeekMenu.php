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
/**
 * @property list<array{date: string, meal_id: string, name: string, servings: int, products: list<array{product_id: string, name: string, amount: float|int, unit: string}>}> $entries
 */
final class WeekMenu extends Model
{
    /** @use HasFactory<WeekMenuFactory> */
    use HasFactory;

    /** Portions per planned day have no practical limit; this keeps them a safe 32-bit integer. */
    public const int MAX_SERVINGS = 2_147_483_647;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return Collection<int, array{meal_id: string, name: string, servings: int, products: list<array{product_id: string, name: string, amount: float, unit: string}>}>
     */
    public function mealsForDate(string $date): Collection
    {
        return collect($this->entries)
            ->where('date', $date)
            ->map(fn (array $entry): array => [
                'meal_id' => $entry['meal_id'],
                'name' => $entry['name'],
                'servings' => $entry['servings'],
                'products' => array_map(fn (array $product): array => [
                    'product_id' => $product['product_id'],
                    'name' => $product['name'],
                    'amount' => round($product['amount'] * $entry['servings'], 2),
                    'unit' => $product['unit'],
                ], $entry['products']),
            ])->values();
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PrepDay;
use Database\Factories\MealFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

#[Connection('mongodb')]
#[Table('meals')]
#[UseFactory(MealFactory::class)]
/**
 * @property list<array{product_id: string, name: string, amount: float|int, unit: string}> $products
 */
final class Meal extends Model
{
    /** @use HasFactory<MealFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'servings' => 'integer',
            'prep_day' => PrepDay::class,
            'products' => 'array',
            'nutriments' => 'array',
        ];
    }
}

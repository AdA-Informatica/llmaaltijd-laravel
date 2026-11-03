<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductInteractionType;
use Database\Factories\ProductInteractionFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

#[Connection('mongodb')]
#[Table('product_interactions')]
#[UseFactory(ProductInteractionFactory::class)]
/**
 * One piece of implicit feedback: what a user did with which product, and
 * from which product they got there.
 *
 * @property ProductInteractionType $type
 * @property string $barcode
 * @property string|null $source_barcode
 */
final class ProductInteraction extends Model
{
    /** @use HasFactory<ProductInteractionFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => ProductInteractionType::class,
        ];
    }
}

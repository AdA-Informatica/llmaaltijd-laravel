<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Table;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsToMany;

#[Connection('mongodb')]
#[Table('products')]
final class Product extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'barcode',
        'name',
        'categories',
        'ingredients_text',
        'nova_groups',
        'nova_estimated',
        'nutriments',
        'nutrients',
        'prep_score',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'categories' => 'array',
            'nova_groups' => 'integer',
            'nova_estimated' => 'boolean',
            'nutriments' => 'array',
            'nutrients' => 'array',
            'prep_score' => 'array',
        ];
    }
}

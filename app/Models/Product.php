<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{

    protected $fillable = [
        'id' => 'integer',
        'name' => 'string',
        'categories' => 'array',
        'ingredients_text' => 'string',
        'nova_groups' => 'integer',
        'nutriments' => [
            'energy_kcal_100g' => 'integer',
            'proteins_100g' => 'integer',
            'carbohydrates_100g' => 'integer',
            'fat_100g' => 'integer',
            'sugars_100g' => 'integer',
            'salt_100g' => 'integer'
        ]
    ];
}

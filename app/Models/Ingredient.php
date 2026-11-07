<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    protected $fillable = [
        'product' => Product::class,
        'amount' => 'float',
        'unit' => 'string',
    ];
}

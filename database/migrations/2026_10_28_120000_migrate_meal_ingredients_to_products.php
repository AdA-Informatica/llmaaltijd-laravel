<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        DB::connection('mongodb')->table('meals')->get()->each(function (object $meal): void {
            $ingredients = data_get($meal, 'ingredients');

            if (! is_array($ingredients) || data_get($meal, 'products') !== null) {
                return;
            }

            $products = array_map(static fn (array $ingredient): array => [
                'name' => $ingredient['label'] ?? '',
                'amount' => $ingredient['quantity'] ?? null,
                'unit' => $ingredient['unit'] ?? '',
            ], $ingredients);

            DB::connection('mongodb')->table('meals')->where('id', data_get($meal, 'id'))->update(['products' => $products]);
        });
    }

    public function down(): void
    {
        DB::connection('mongodb')->table('meals')->get()->each(function (object $meal): void {
            $products = data_get($meal, 'products');

            if (! is_array($products)) {
                return;
            }

            $ingredients = array_map(static fn (array $product): array => [
                'label' => $product['name'] ?? '',
                'quantity' => $product['amount'] ?? null,
                'unit' => $product['unit'] ?? '',
            ], $products);

            DB::connection('mongodb')->table('meals')->where('id', data_get($meal, 'id'))->update(['ingredients' => $ingredients]);
        });
    }
};

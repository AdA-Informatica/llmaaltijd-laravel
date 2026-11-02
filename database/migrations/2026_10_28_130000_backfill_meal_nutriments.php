<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        $database = DB::connection('mongodb');
        $productsById = [];
        $productsByBarcode = [];

        foreach ($database->table('products')->get() as $product) {
            $productId = data_get($product, '_id', data_get($product, 'id'));
            $productsById[(string) $productId] = $product;

            $barcode = data_get($product, 'barcode');
            if (is_string($barcode) && $barcode !== '') {
                $productsByBarcode[$barcode] ??= $product;
            }
        }

        foreach ($database->table('meals')->get() as $meal) {
            $totals = [];

            foreach ((array) data_get($meal, 'products', []) as $mealProduct) {
                $product = $productsById[(string) data_get($mealProduct, 'product_id')] ?? null;

                if ($product === null) {
                    $product = $productsByBarcode[(string) data_get($mealProduct, 'barcode')] ?? null;
                }

                if ($product === null) {
                    continue;
                }

                $amount = (float) data_get($mealProduct, 'amount', 0);
                foreach ((array) data_get($product, 'nutrients', []) as $name => $nutrient) {
                    $unit = data_get($nutrient, 'unit', $name === 'energy' ? 'kcal' : 'g');
                    $totals[$name] ??= ['value' => null, 'unit' => $unit, 'estimated' => false];
                    $totals[$name]['estimated'] = $totals[$name]['estimated'] || (bool) data_get($nutrient, 'estimated', false);

                    $value = data_get($nutrient, 'value');
                    if (is_numeric($value)) {
                        $totals[$name]['value'] = ($totals[$name]['value'] ?? 0) + ((float) $value * $amount / 100);
                    }
                }
            }

            $mealId = data_get($meal, '_id', data_get($meal, 'id'));
            $database->table('meals')->where('id', $mealId)->update(['nutriments' => $totals]);
        }
    }

    public function down(): void
    {
        $database = DB::connection('mongodb');

        foreach ($database->table('meals')->get() as $meal) {
            $mealId = data_get($meal, '_id', data_get($meal, 'id'));
            $database->table('meals')->where('id', $mealId)->update(['nutriments' => null]);
        }
    }
};

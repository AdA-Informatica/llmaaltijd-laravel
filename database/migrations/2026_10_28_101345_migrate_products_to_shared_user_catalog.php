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
        $products = $database->table('products')->get();
        $users = $database->table('users')->get();
        $productsById = [];
        $productsByBarcode = [];
        $usersByProduct = [];

        foreach ($products as $product) {
            $productId = data_get($product, '_id', data_get($product, 'id'));
            $productKey = (string) $productId;
            $productsById[$productKey] = $productId;

            $barcode = data_get($product, 'barcode');
            if (is_string($barcode) && $barcode !== '') {
                $productsByBarcode[$barcode] ??= $productId;
            }

            $userId = data_get($product, 'user_id');
            if ($userId !== null) {
                $usersByProduct[$productKey][(string) $userId] = $userId;
            }

            foreach ((array) data_get($product, 'user_ids', []) as $linkedUserId) {
                $usersByProduct[$productKey][(string) $linkedUserId] = $linkedUserId;
            }
        }

        foreach ($database->table('meals')->get() as $meal) {
            $userId = data_get($meal, 'user_id');
            if ($userId === null) {
                continue;
            }

            foreach ((array) data_get($meal, 'products', []) as $mealProduct) {
                $productReference = data_get($mealProduct, 'product_id');
                $productId = $productsById[(string) $productReference] ?? null;

                if ($productId === null) {
                    $barcode = data_get($mealProduct, 'barcode');
                    if (is_string($barcode)) {
                        $productId = $productsByBarcode[$barcode] ?? null;
                    }
                }

                if ($productId !== null) {
                    $usersByProduct[(string) $productId][(string) $userId] = $userId;
                }
            }
        }

        foreach ($users as $user) {
            $userId = data_get($user, '_id', data_get($user, 'id'));
            $productIds = array_values((array) data_get($user, 'product_ids', []));
            $database->table('users')->where('id', $userId)->update(['product_ids' => $productIds]);
        }

        foreach ($products as $product) {
            $productId = data_get($product, '_id', data_get($product, 'id'));
            $productKey = (string) $productId;
            $userIds = array_values($usersByProduct[$productKey] ?? []);

            $database->table('products')->where('id', $productId)->update(['user_ids' => $userIds]);

            foreach ($userIds as $userId) {
                $user = $database->table('users')->where('id', $userId)->first();
                $productIds = array_values((array) data_get($user, 'product_ids', []));
                $knownIds = array_map(static fn (mixed $id): string => (string) $id, $productIds);

                if (! in_array($productKey, $knownIds, true)) {
                    $productIds[] = $productId;
                    $database->table('users')->where('id', $userId)->update(['product_ids' => $productIds]);
                }
            }
        }
    }

    public function down(): void
    {
        $database = DB::connection('mongodb');

        foreach ($database->table('products')->get() as $product) {
            $userIds = array_values((array) data_get($product, 'user_ids', []));
            if ($userIds !== []) {
                $database->table('products')->where('id', data_get($product, 'id'))->update(['user_id' => $userIds[0]]);
            }

            $database->table('products')->where('id', data_get($product, 'id'))->update(['user_ids' => []]);
        }

        foreach ($database->table('users')->get() as $user) {
            $database->table('users')->where('id', data_get($user, 'id'))->update(['product_ids' => []]);
        }
    }
};

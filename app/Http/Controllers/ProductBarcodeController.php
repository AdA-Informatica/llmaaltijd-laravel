<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;

final readonly class ProductBarcodeController
{
    public function __invoke(string $barcode): JsonResponse
    {
        try {
            $response = Http::acceptJson()
                ->timeout(30)
                ->get(
                    rtrim((string) config('services.python_api.url'), '/').'/barcode',
                    [
                        'barcode' => $barcode,
                    ],
                );
        } catch (ConnectionException) {
            return response()->json([
                'message' => 'De voedingswaardenservice is niet bereikbaar.',
            ], 503);
        }

        if ($response->failed()) {
            return response()->json([
                'message' => 'Het product kon niet worden opgehaald.',
            ], 502);
        }

        $product = data_get($response->json(), 'hits.0');

        if (!is_array($product)) {
            return response()->json([
                'message' => 'Product niet gevonden.',
            ], 404);
        }

        $nutriments = $product['nutriments'] ?? [];

        return response()->json([
            'product' => [
                'barcode' => $product['code'] ?? $barcode,
                'name' => $product['product_name'] ?? 'Onbekend product',

                'nutrients' => [
                    'energy' => $nutriments['energy-kcal_100g'] ?? null,
                    'protein' => $nutriments['proteins_100g'] ?? null,
                    'carbohydrates' => $nutriments['carbohydrates_100g'] ?? null,
                    'fat' => $nutriments['fat_100g'] ?? null,
                    'sugars' => $nutriments['sugars_100g'] ?? null,
                    'salt' => $nutriments['salt_100g'] ?? null,
                ],

                'estimated_fields' => $product['estimated_fields'] ?? [],
            ],
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * The only gateway from Laravel to the Python nutrition service. The browser
 * never talks to Python or Open Food Facts directly.
 *
 * @phpstan-type Nutrient array{value: float|null, unit: string, estimated: bool}
 * @phpstan-type ScannedProduct array{
 *     barcode: string,
 *     name: string|null,
 *     nutrients: array<string, Nutrient>
 * }
 */
final readonly class PythonService
{
    /**
     * Nutrients shown in the interface, mapped to their Open Food Facts key
     * and display unit. The order here is the order on screen.
     *
     * @var array<string, array{key: string, unit: string}>
     */
    private const NUTRIENTS = [
        'energy' => ['key' => 'energy-kcal_100g', 'unit' => 'kcal'],
        'protein' => ['key' => 'proteins_100g', 'unit' => 'g'],
        'carbohydrates' => ['key' => 'carbohydrates_100g', 'unit' => 'g'],
        'fat' => ['key' => 'fat_100g', 'unit' => 'g'],
        'sugars' => ['key' => 'sugars_100g', 'unit' => 'g'],
        'salt' => ['key' => 'salt_100g', 'unit' => 'g'],
    ];

    public function __construct(
        #[Config('services.python_api.url')]
        private string $baseUrl,
        #[Config('services.python_api.timeout')]
        private int $timeout,
    ) {}

    /**
     * Looks up a product by barcode. Missing nutrients are estimated by the
     * Python service; those are flagged with `estimated: true`.
     *
     * @param  string  $barcode  Validated numeric barcode.
     * @return ScannedProduct|null Null when the product is unknown.
     *
     * @throws PythonServiceException When the service is unreachable or fails.
     */
    public function findProductByBarcode(string $barcode): ?array
    {
        try {
            $response = Http::acceptJson()
                ->timeout($this->timeout)
                ->get(rtrim($this->baseUrl, '/').'/barcode', [
                    'barcode' => $barcode,
                ]);
        } catch (ConnectionException $exception) {
            throw PythonServiceException::unreachable($exception);
        }

        if ($response->notFound()) {
            return null;
        }

        if ($response->failed()) {
            throw PythonServiceException::failedResponse($response->status());
        }

        $product = $response->json();

        if (! is_array($product) || ($product['code'] ?? '') === '') {
            return null;
        }

        return $this->toScannedProduct($product);
    }

    /**
     * Converts the Python response into the shape used by the interface, so
     * views never depend on Open Food Facts field names.
     *
     * @param  array<string, mixed>  $product  Product returned by Python `/barcode`.
     * @return ScannedProduct
     */
    private function toScannedProduct(array $product): array
    {
        $nutriments = is_array($product['nutriments'] ?? null) ? $product['nutriments'] : [];
        $estimatedFields = is_array($product['estimated_fields'] ?? null) ? $product['estimated_fields'] : [];
        $name = is_string($product['product_name'] ?? null) ? trim($product['product_name']) : '';

        $nutrients = [];

        foreach (self::NUTRIENTS as $nutrient => ['key' => $key, 'unit' => $unit]) {
            $value = is_numeric($nutriments[$key] ?? null) ? (float) $nutriments[$key] : null;

            $nutrients[$nutrient] = [
                'value' => $value,
                'unit' => $unit,
                'estimated' => $value !== null && in_array($key, $estimatedFields, true),
            ];
        }

        return [
            'barcode' => (string) $product['code'],
            'name' => $name === '' ? null : $name,
            'nutrients' => $nutrients,
        ];
    }
}

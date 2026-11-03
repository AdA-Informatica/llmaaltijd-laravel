<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\NovaGroup;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * The only gateway from Laravel to the Python nutrition service. The browser
 * never talks to Python or Open Food Facts directly.
 *
 * @phpstan-type Nutrient array{value: float|null, unit: string, estimated: bool}
 * @phpstan-type Nova array{group: int|null, estimated: bool}
 * @phpstan-type ScannedProduct array{
 *     barcode: string,
 *     name: string|null,
 *     categories: list<string>,
 *     ingredients_text: string|null,
 *     nutrients: array<string, Nutrient>,
 *     nova: Nova
 * }
 * @phpstan-type PrepScoreFactor array{key: string, value: float|null, score: int, weight: int, points: int, estimated: bool, note: string|null}
 * @phpstan-type PrepScore array{
 *     total: int|null,
 *     based_on_estimates: bool,
 *     price_status: string|null,
 *     factors: list<PrepScoreFactor>
 * }
 * @phpstan-type ScoredProduct array{
 *     barcode: string,
 *     name: string|null,
 *     categories: list<string>,
 *     ingredients_text: string|null,
 *     nova_groups: int|null,
 *     nova_estimated: bool,
 *     nutrients: array<string, Nutrient>,
 *     prep_score: PrepScore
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

    /**
     * Open Food Facts key of the NOVA group. Python lists the same key in
     * `estimated_fields` when the group was predicted instead of known.
     */
    private const NOVA_GROUP_KEY = 'nova_group';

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
        $product = $this->getProduct('barcode', ['barcode' => $barcode]);

        return $product === null ? null : $this->toScannedProduct($product);
    }

    /**
     * Looks up a product including its Prep-score.
     *
     * @param  string  $barcode  Validated numeric barcode.
     * @return ScoredProduct|null Null when the product is unknown.
     *
     * @throws PythonServiceException When the service is unreachable or fails.
     */
    public function findProductWithPrepScore(string $barcode): ?array
    {
        $product = $this->getProduct('barcode', ['barcode' => $barcode]);

        return $product === null ? null : $this->toScoredProduct($product);
    }

    /**
     * Searches products. Python returns them sorted by Prep-score and limits
     * the number of results.
     *
     * @param  string  $searchTerm  Validated search term.
     * @return list<ScoredProduct>
     *
     * @throws PythonServiceException When the service is unreachable or fails.
     */
    public function searchProducts(string $searchTerm, string $category = ''): array
    {
        $query = ['q' => $searchTerm];

        if ($category !== '') {
            $query['category'] = $category;
        }

        $response = $this->get('products/search', $query);

        if ($response->failed()) {
            throw PythonServiceException::failedResponse($response->status());
        }

        $products = $response->json();

        if (! is_array($products)) {
            return [];
        }

        return array_values(array_map(
            fn (array $product): array => $this->toScoredProduct($product),
            array_filter($products, fn (mixed $product): bool => is_array($product) && ($product['code'] ?? '') !== ''),
        ));
    }

    /**
     * @param  array<string, string>  $query
     *
     * @throws PythonServiceException When the service is unreachable.
     */
    private function get(string $path, array $query = []): Response
    {
        try {
            return Http::acceptJson()
                ->timeout($this->timeout)
                ->get(rtrim($this->baseUrl, '/').'/'.$path, $query);
        } catch (ConnectionException $exception) {
            throw PythonServiceException::unreachable($exception);
        }
    }

    /**
     * @param  array<string, string>  $query
     * @return array<string, mixed>|null Null when the product is unknown.
     *
     * @throws PythonServiceException When the service is unreachable or fails.
     */
    private function getProduct(string $path, array $query = []): ?array
    {
        $response = $this->get($path, $query);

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

        return $product;
    }

    /**
     * Converts the Python response into the shape used by the interface, so
     * views never depend on Open Food Facts field names.
     *
     * @param  array<string, mixed>  $product  Product returned by Python.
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
            'categories' => array_values(array_filter(
                is_array($product['categories_tags'] ?? null) ? $product['categories_tags'] : [],
                'is_string',
            )),
            'ingredients_text' => is_string($product['ingredients_text'] ?? null) ? trim($product['ingredients_text']) : null,
            'nova_groups' => is_numeric($product['nova_group'] ?? null) ? (int) $product['nova_group'] : null,
            'nova_estimated' => in_array('nova_group', $estimatedFields, true)
                || in_array('nova_groups', $estimatedFields, true),
            'nutrients' => $nutrients,
            'nova' => $this->toNova($product[self::NOVA_GROUP_KEY] ?? null, $estimatedFields),
        ];
    }

    /**
     * Reads the NOVA group. Anything outside the known groups is treated as
     * unknown, so the interface never shows a group that does not exist.
     *
     * @param  mixed  $value  `nova_group` from the Python response.
     * @param  array<mixed>  $estimatedFields  Keys Python estimated.
     * @return array{group: int|null, estimated: bool}
     */
    private function toNova(mixed $value, array $estimatedFields): array
    {
        $group = is_numeric($value) ? NovaGroup::tryFrom((int) $value) : null;

        return [
            'group' => $group?->value,
            'estimated' => $group !== null && in_array(self::NOVA_GROUP_KEY, $estimatedFields, true),
        ];
    }

    /**
     * @param  array<string, mixed>  $product  Product returned by Python `/barcode` or `/products/search`.
     * @return ScoredProduct
     */
    private function toScoredProduct(array $product): array
    {
        $prepScore = is_array($product['prep_score'] ?? null) ? $product['prep_score'] : [];
        $health = is_array($prepScore['health'] ?? null) ? $prepScore['health'] : [];
        $factors = is_array($health['factors'] ?? null) ? $health['factors'] : [];

        return [
            ...$this->toScannedProduct($product),
            'prep_score' => [
                'total' => is_numeric($prepScore['total'] ?? null) ? (int) $prepScore['total'] : null,
                'based_on_estimates' => ($prepScore['based_on_estimates'] ?? false) === true,
                'price_status' => is_string($prepScore['price']['status'] ?? null) ? $prepScore['price']['status'] : null,
                'factors' => array_values(array_map(
                    fn (array $factor): array => [
                        'key' => $factor['key'],
                        'value' => is_numeric($factor['value'] ?? null) ? (float) $factor['value'] : null,
                        'score' => (int) ($factor['score'] ?? 0),
                        'weight' => (int) ($factor['weight'] ?? 0),
                        'points' => (int) ($factor['points'] ?? 0),
                        'estimated' => ($factor['estimated'] ?? false) === true,
                        'note' => is_string($factor['note'] ?? null) ? $factor['note'] : null,
                    ],
                    array_filter($factors, fn (mixed $factor): bool => is_array($factor) && is_string($factor['key'] ?? null)),
                )),
            ],
        ];
    }
}

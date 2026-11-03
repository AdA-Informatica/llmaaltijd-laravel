<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\NovaGroup;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * The only gateway from Laravel to the Python nutrition service. The browser
 * never talks to Python or Open Food Facts directly.
 *
 * @phpstan-type Nutrient array{value: float|null, unit: string, estimated: bool}
 * @phpstan-type Nova array{group: int|null, estimated: bool, confidence: float|null, reasons: list<string>}
 * @phpstan-type Serving array{size: string|null, grams: float|null}
 * @phpstan-type ScannedProduct array{
 *     barcode: string,
 *     name: string|null,
 *     brand: string|null,
 *     serving: Serving,
 *     categories: list<string>,
 *     category_names: array<string, string>,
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
 *     brand: string|null,
 *     serving: Serving,
 *     categories: list<string>,
 *     category_names: array<string, string>,
 *     ingredients_text: string|null,
 *     nova_groups: int|null,
 *     nova_estimated: bool,
 *     nutrients: array<string, Nutrient>,
 *     prep_score: PrepScore
 * }
 * @phpstan-type AlternativeReason array{key: string, original_value: float|null, alternative_value: float|null, points_difference: int, estimated: bool, note: string|null}
 * @phpstan-type Alternative array{
 *     product: ScoredProduct,
 *     category: string,
 *     category_name: string|null,
 *     score_difference: int,
 *     reasons: list<AlternativeReason>
 * }
 * @phpstan-type Alternatives array{status: string, alternatives: list<Alternative>}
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

    /**
     * Finding alternatives takes several Open Food Facts searches, so the
     * answer per barcode is kept for a day.
     */
    private const int ALTERNATIVES_CACHE_SECONDS = 86_400;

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
     * Finds comparable products with a clearly better Prep-score. Python
     * decides what "comparable" and "better" mean (same category, at least
     * 10 points higher also on known values alone, most alike nutrient
     * profile and name first) and explains every choice with the factors
     * that differ most.
     *
     * @param  string  $barcode  Validated numeric barcode.
     * @return Alternatives|null Null when the product is unknown.
     *
     * @throws PythonServiceException When the service is unreachable or fails.
     */
    public function findAlternatives(string $barcode): ?array
    {
        return Cache::remember(
            "python.alternatives.{$barcode}",
            self::ALTERNATIVES_CACHE_SECONDS,
            fn (): ?array => $this->fetchAlternatives($barcode),
        );
    }

    /**
     * @return Alternatives|null
     *
     * @throws PythonServiceException When the service is unreachable or fails.
     */
    private function fetchAlternatives(string $barcode): ?array
    {
        $response = $this->get('products/alternatives', ['barcode' => $barcode]);

        if ($response->notFound()) {
            return null;
        }

        if ($response->failed()) {
            throw PythonServiceException::failedResponse($response->status());
        }

        $body = $response->json();
        $alternatives = is_array($body['alternatives'] ?? null) ? $body['alternatives'] : [];

        return [
            'status' => is_string($body['status'] ?? null) ? $body['status'] : 'none_found',
            'alternatives' => array_values(array_map(
                fn (array $alternative): array => $this->toAlternative($alternative),
                array_filter(
                    $alternatives,
                    fn (mixed $alternative): bool => is_array($alternative) && ($alternative['code'] ?? '') !== '' && is_array($alternative['comparison'] ?? null),
                ),
            )),
        ];
    }

    /**
     * @param  array<string, mixed>  $alternative  Alternative returned by Python.
     * @return Alternative
     */
    private function toAlternative(array $alternative): array
    {
        $comparison = $alternative['comparison'];
        $reasons = is_array($comparison['reasons'] ?? null) ? $comparison['reasons'] : [];

        return [
            'product' => $this->toScoredProduct($alternative),
            'category' => (string) ($comparison['category'] ?? ''),
            'category_name' => is_string($comparison['category_name'] ?? null) ? $comparison['category_name'] : null,
            'score_difference' => (int) ($comparison['score_difference'] ?? 0),
            'reasons' => array_values(array_map(
                fn (array $reason): array => [
                    'key' => $reason['key'],
                    'original_value' => is_numeric($reason['original_value'] ?? null) ? (float) $reason['original_value'] : null,
                    'alternative_value' => is_numeric($reason['alternative_value'] ?? null) ? (float) $reason['alternative_value'] : null,
                    'points_difference' => (int) ($reason['points_difference'] ?? 0),
                    'estimated' => ($reason['estimated'] ?? false) === true,
                    'note' => is_string($reason['note'] ?? null) ? $reason['note'] : null,
                ],
                array_filter($reasons, fn (mixed $reason): bool => is_array($reason) && is_string($reason['key'] ?? null)),
            )),
        ];
    }

    /**
     * Recommends products for a user from everyone's recorded interactions.
     * Python factorizes the user-product matrix; new users get what others
     * like, and without any history the best meal-prep staples (cold start).
     *
     * @param  list<array{user_id: string, barcode: string, kind: string}>  $interactions
     * @return list<ScoredProduct&array{strategy: string}>
     *
     * @throws PythonServiceException When the service is unreachable or fails.
     */
    public function recommendProducts(string $userId, array $interactions, int $limit): array
    {
        try {
            $response = Http::acceptJson()
                ->timeout($this->timeout)
                ->post(rtrim($this->baseUrl, '/').'/recommendations', ['user_id' => $userId, 'interactions' => $interactions, 'limit' => $limit]);
        } catch (ConnectionException $exception) {
            throw PythonServiceException::unreachable($exception);
        }

        if ($response->failed()) {
            throw PythonServiceException::failedResponse($response->status());
        }

        $recommendations = $response->json('recommendations');

        return array_values(array_map(
            fn (array $product): array => [...$this->toScoredProduct($product), 'strategy' => (string) ($product['strategy'] ?? 'starter')],
            array_filter(is_array($recommendations) ? $recommendations : [], fn (mixed $product): bool => is_array($product) && ($product['code'] ?? '') !== ''),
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
        $brands = is_array($product['brands'] ?? null) ? array_values(array_filter($product['brands'], 'is_string')) : [];
        $servingSize = is_string($product['serving_size'] ?? null) ? trim($product['serving_size']) : '';
        $servingGrams = is_numeric($product['serving_quantity'] ?? null) && (float) $product['serving_quantity'] > 0
            ? (float) $product['serving_quantity']
            : null;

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
            'brand' => $brands[0] ?? null,
            'serving' => ['size' => $servingSize === '' ? null : $servingSize, 'grams' => $servingGrams],
            'categories' => array_values(array_filter(
                is_array($product['categories_tags'] ?? null) ? $product['categories_tags'] : [],
                'is_string',
            )),
            'category_names' => array_filter(
                is_array($product['category_names'] ?? null) ? $product['category_names'] : [],
                static fn (mixed $name, mixed $tag): bool => is_string($tag) && is_string($name) && trim($name) !== '',
                ARRAY_FILTER_USE_BOTH,
            ),
            'ingredients_text' => is_string($product['ingredients_text'] ?? null) ? trim($product['ingredients_text']) : null,
            'nova_groups' => is_numeric($product['nova_group'] ?? null) ? (int) $product['nova_group'] : null,
            'nova_estimated' => in_array('nova_group', $estimatedFields, true)
                || in_array('nova_groups', $estimatedFields, true),
            'nutrients' => $nutrients,
            'nova' => $this->toNova($product, $estimatedFields),
        ];
    }

    /**
     * Reads the NOVA group. Anything outside the known groups is treated as
     * unknown, so the interface never shows a group that does not exist. An
     * estimated group comes with the model's confidence and the product
     * properties that weighed most (Dutch labels from Python).
     *
     * @param  array<string, mixed>  $product  Product returned by Python.
     * @param  array<mixed>  $estimatedFields  Keys Python estimated.
     * @return Nova
     */
    private function toNova(array $product, array $estimatedFields): array
    {
        $value = $product[self::NOVA_GROUP_KEY] ?? null;
        $group = is_numeric($value) ? NovaGroup::tryFrom((int) $value) : null;
        $estimated = $group !== null && in_array(self::NOVA_GROUP_KEY, $estimatedFields, true);
        $reasons = is_array($product['nova_reasons'] ?? null) ? $product['nova_reasons'] : [];

        return [
            'group' => $group?->value,
            'estimated' => $estimated,
            'confidence' => $estimated && is_numeric($product['nova_confidence'] ?? null) ? (float) $product['nova_confidence'] : null,
            'reasons' => $estimated ? array_values(array_filter(array_map(
                fn (mixed $reason): ?string => is_array($reason) && is_string($reason['label'] ?? null) ? $reason['label'] : null,
                $reasons,
            ))) : [],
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

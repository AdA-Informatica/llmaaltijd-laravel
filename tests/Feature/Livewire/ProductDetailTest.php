<?php

declare(strict_types=1);

namespace Tests\Feature\Livewire;

use App\Livewire\ProductDetail;
use App\Models\User;
use App\Services\PythonServiceException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

final class ProductDetailTest extends TestCase
{
    private const string PYTHON_URL = 'http://python.test';

    private const string BARCODE = '3017624010701';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.python_api.url', self::PYTHON_URL);
        Http::preventStrayRequests();
    }

    public function test_product_page_renders_the_detail_component(): void
    {
        $this->withoutVite();

        $response = $this->actingAs(User::factory()->make())->get(route('products.show', self::BARCODE));

        $response->assertOk()->assertSeeLivewire(ProductDetail::class);
    }

    public function test_product_opened_from_the_scanner_links_back_to_the_scanned_result(): void
    {
        $this->withoutVite();

        $response = $this->actingAs(User::factory()->make())->get(route('products.show', ['product' => self::BARCODE, 'from' => 'scanner']));

        $response->assertOk()
            ->assertSee(route('scanner.index', ['barcode' => self::BARCODE]))
            ->assertSee('aria-label="Terug naar scanner"', false);
    }

    public function test_product_page_rejects_an_invalid_barcode_with_404(): void
    {
        $response = $this->actingAs(User::factory()->make())->get('/products/not-a-barcode');

        $response->assertNotFound();
    }

    public function test_product_shows_prep_score_with_its_factors(): void
    {
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct())]);

        $component = Livewire::test(ProductDetail::class, ['barcode' => self::BARCODE]);

        $component
            ->assertSet('error', null)
            ->assertSet('product.prep_score.total', 15)
            ->assertSet('product.prep_score.factors.1', ['key' => 'fiber', 'value' => 0.01, 'score' => 0, 'weight' => 10, 'points' => 0, 'estimated' => true, 'note' => null])
            ->assertSeeText('Testpasta')
            ->assertSeeText('Zout')
            ->assertSeeText('Vezels')
            ->assertSeeText('Laag')
            ->assertSeeText('Deze score is deels gebaseerd op geschatte waarden.')
            ->assertDontSeeText('Prijs telt nog niet mee in de score.')
            ->assertSeeLivewire('product-alternatives');
    }

    public function test_saved_product_can_be_removed_and_added_again(): void
    {
        $user = User::factory()->create();
        $product = $user->products()->create(['barcode' => self::BARCODE, 'name' => 'Testpasta']);
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct())]);

        $component = Livewire::actingAs($user)->test(ProductDetail::class, ['barcode' => self::BARCODE]);

        $component->assertSet('saved', true)
            ->assertSeeText('Verwijderen uit mijn producten')
            ->call('removeFromCatalog')
            ->assertSet('saved', false)
            ->assertSeeText('Toevoegen aan mijn producten');
        $this->assertFalse($user->fresh()->products()->where('barcode', self::BARCODE)->exists());
        $this->assertNotNull($product->fresh());

        $component->call('saveToCatalog')->assertSet('saved', true);
        $this->assertTrue($user->fresh()->products()->where('barcode', self::BARCODE)->exists());

        $product->delete();
        $user->delete();
    }

    public function test_factors_show_their_points_and_notes(): void
    {
        $product = $this->pythonProduct(total: 100);
        $product['prep_score']['health']['factors'] = [
            ['key' => 'sugars', 'kind' => 'limit', 'value' => 10.4, 'score' => 69, 'weight' => 50, 'points' => 0, 'estimated' => false, 'note' => 'natural_sugars'],
            ['key' => 'nova', 'kind' => 'limit', 'value' => 4, 'score' => 0, 'weight' => 30, 'points' => -30, 'estimated' => false, 'note' => null],
            ['key' => 'fruits_vegetables_legumes', 'kind' => 'bonus', 'value' => 100, 'score' => 100, 'weight' => 20, 'points' => 20, 'estimated' => false, 'note' => null],
        ];
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($product)]);

        $component = Livewire::test(ProductDetail::class, ['barcode' => self::BARCODE]);

        $component
            ->assertSeeText('Onbewerkt product: natuurlijke suikers tellen niet mee.')
            ->assertSeeText('Bewerking (NOVA)')
            ->assertSeeText('NOVA-groep 4')
            ->assertSeeText('-30 punten')
            ->assertSeeText('Groente, fruit en peulvruchten')
            ->assertSeeText('+20 punten');
    }

    public function test_product_without_enough_data_shows_no_score(): void
    {
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct(total: null))]);

        $component = Livewire::test(ProductDetail::class, ['barcode' => self::BARCODE]);

        $component
            ->assertSet('product.prep_score.total', null)
            ->assertSeeText('Geen score')
            ->assertSeeText('Er zijn te weinig voedingswaarden bekend om een score te berekenen.');
    }

    public function test_unknown_product_shows_not_found_message(): void
    {
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response(['detail' => 'Not Found'], 404)]);

        $component = Livewire::test(ProductDetail::class, ['barcode' => self::BARCODE]);

        $component
            ->assertSet('product', null)
            ->assertSet('error', 'Dit product is niet gevonden in Open Food Facts.');
    }

    public function test_unreachable_python_service_shows_unavailable_message_and_reports_it(): void
    {
        Exceptions::fake();
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::failedConnection()]);

        $component = Livewire::test(ProductDetail::class, ['barcode' => self::BARCODE]);

        $component->assertSet('error', 'De producten konden niet worden opgehaald. Probeer het later opnieuw.');
        Exceptions::assertReported(PythonServiceException::class);
    }

    /**
     * Mirrors the response of the Python `/barcode` endpoint.
     *
     * @return array<string, mixed>
     */
    private function pythonProduct(?int $total = 15): array
    {
        return [
            'code' => self::BARCODE,
            'product_name' => 'Testpasta',
            'categories_tags' => ['en:pastas'],
            'nutriments' => [
                'energy-kcal_100g' => 539.0,
                'proteins_100g' => 6.3,
                'carbohydrates_100g' => 57.5,
                'fat_100g' => 30.9,
                'sugars_100g' => 56.3,
                'salt_100g' => 0.11,
                'fiber_100g' => 0.01,
            ],
            'estimated_fields' => ['fiber_100g'],
            'prep_score' => [
                'version' => '1.0',
                'status' => $total === null ? 'insufficient_data' : 'ok',
                'total' => $total,
                'based_on_estimates' => true,
                'health' => [
                    'score' => $total,
                    'factors' => [
                        ['key' => 'salt', 'value' => 0.11, 'score' => 100, 'weight' => 15, 'estimated' => false],
                        ['key' => 'fiber', 'value' => 0.01, 'score' => 0, 'weight' => 10, 'estimated' => true],
                    ],
                ],
                'price' => ['status' => 'not_used', 'score' => null],
            ],
        ];
    }
}

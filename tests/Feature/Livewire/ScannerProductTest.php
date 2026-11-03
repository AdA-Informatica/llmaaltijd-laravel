<?php

declare(strict_types=1);

namespace Tests\Feature\Livewire;

use App\Enums\ProductInteractionType;
use App\Livewire\ScannerProduct;
use App\Models\User;
use App\Services\PythonServiceException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

final class ScannerProductTest extends TestCase
{
    private const string PYTHON_URL = 'http://python.test';

    private const string BARCODE = '8712345678906';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.python_api.url', self::PYTHON_URL);
        Http::preventStrayRequests();
    }

    public function test_scanner_page_renders_the_product_component(): void
    {
        $this->withoutVite();

        $response = $this->actingAs(User::factory()->make())->get(route('scanner.index'));

        $response->assertOk()->assertSeeLivewire(ScannerProduct::class);
    }

    public function test_scanner_page_passes_only_a_valid_barcode_on_to_restore(): void
    {
        $this->withoutVite();
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct())]);
        $user = User::factory()->make();

        $this->actingAs($user)->get(route('scanner.index', ['barcode' => self::BARCODE]))
            ->assertOk()->assertSee('data-restore-barcode="'.self::BARCODE.'"', false);
        $this->actingAs($user)->get(route('scanner.index', ['barcode' => '<script>']))
            ->assertOk()->assertSee('data-restore-barcode=""', false);
    }

    public function test_barcode_in_the_url_shows_its_product_again(): void
    {
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct())]);

        Livewire::withQueryParams(['barcode' => self::BARCODE])
            ->test(ScannerProduct::class)
            ->assertSet('product.name', 'Testpasta')
            ->assertSee(route('products.show', ['product' => self::BARCODE, 'from' => 'scanner']));
    }

    public function test_scanned_barcode_is_kept_in_the_url_until_scanning_again(): void
    {
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct())]);

        Livewire::test(ScannerProduct::class)
            ->call('lookupProduct', self::BARCODE)
            ->assertSet('scannedBarcode', self::BARCODE)
            ->call('resetProduct')
            ->assertSet('scannedBarcode', '');
    }

    public function test_scanned_barcode_shows_python_product_and_marks_estimated_values(): void
    {
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct())]);

        $component = Livewire::test(ScannerProduct::class)->call('lookupProduct', self::BARCODE);

        $component
            ->assertSet('error', null)
            ->assertSet('product.name', 'Testpasta')
            ->assertSet('product.nutrients.protein', ['value' => 12.5, 'unit' => 'g', 'estimated' => true])
            ->assertSet('product.nutrients.energy', ['value' => 350.0, 'unit' => 'kcal', 'estimated' => false])
            ->assertSeeText('Testpasta')
            ->assertSeeText('Geschat');
        Http::assertSent(fn (Request $request): bool => $request->url() === self::PYTHON_URL.'/barcode?barcode='.self::BARCODE);
    }

    public function test_scanned_product_shows_protein_per_100_gram_and_per_portion_with_an_alternative(): void
    {
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct(extra: ['serving_size' => '1 portie (150 g)', 'serving_quantity' => 150]))]);

        $component = Livewire::test(ScannerProduct::class)->call('lookupProduct', self::BARCODE);

        $component
            ->assertSet('product.serving', ['size' => '1 portie (150 g)', 'grams' => 150.0])
            ->assertSeeTextInOrder(['12,5 g', 'eiwit per 100 g', '18,8 g', 'eiwit per portie (150 g)'])
            ->assertSeeLivewire('product-alternatives');
    }

    public function test_a_scan_is_recorded_as_implicit_feedback(): void
    {
        $user = User::factory()->create();
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct())]);

        Livewire::actingAs($user)->test(ScannerProduct::class)->call('lookupProduct', self::BARCODE);

        $this->assertTrue($user->productInteractions()->where('type', ProductInteractionType::ProductScanned)->where('barcode', self::BARCODE)->exists());
        $user->productInteractions()->delete();
        $user->delete();
    }

    public function test_protein_per_portion_is_unknown_without_a_serving_size(): void
    {
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct(extra: ['serving_quantity' => '']))]);

        $component = Livewire::test(ScannerProduct::class)->call('lookupProduct', self::BARCODE);

        $component->assertSet('product.serving.grams', null)->assertSeeText('portiegrootte onbekend');
    }

    public function test_missing_value_that_could_not_be_estimated_shows_unknown_without_estimate_label(): void
    {
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct(
            nutriments: ['sugars_100g' => null],
            estimatedFields: [],
        ))]);

        $component = Livewire::test(ScannerProduct::class)->call('lookupProduct', self::BARCODE);

        $component
            ->assertSet('product.nutrients.sugars', ['value' => null, 'unit' => 'g', 'estimated' => false])
            ->assertSeeText('Onbekend')
            ->assertDontSeeText('Geschat');
    }

    public function test_unknown_product_shows_not_found_message(): void
    {
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response(['detail' => 'Not Found'], 404)]);

        $component = Livewire::test(ScannerProduct::class)->call('lookupProduct', self::BARCODE);

        $component
            ->assertSet('product', null)
            ->assertSet('error', 'Dit product is niet gevonden in Open Food Facts.');
    }

    public function test_python_error_response_shows_unavailable_message_and_reports_it(): void
    {
        Exceptions::fake();
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response('Internal Server Error', 500)]);

        $component = Livewire::test(ScannerProduct::class)->call('lookupProduct', self::BARCODE);

        $component
            ->assertSet('product', null)
            ->assertSet('error', 'De voedingswaarden konden niet worden opgehaald. Probeer het later opnieuw.');
        Exceptions::assertReported(PythonServiceException::class);
    }

    public function test_unreachable_python_service_shows_unavailable_message(): void
    {
        Exceptions::fake();
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::failedConnection()]);

        $component = Livewire::test(ScannerProduct::class)->call('lookupProduct', self::BARCODE);

        $component->assertSet('error', 'De voedingswaarden konden niet worden opgehaald. Probeer het later opnieuw.');
        Exceptions::assertReported(PythonServiceException::class);
    }

    public function test_invalid_barcode_is_rejected_without_calling_python(): void
    {
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct())]);

        $component = Livewire::test(ScannerProduct::class)->call('lookupProduct', 'https://example.com');

        $component->assertHasErrors(['form.barcode' => 'regex'])->assertSet('product', null);
        Http::assertNothingSent();
    }

    public function test_reset_clears_the_scanned_product(): void
    {
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct())]);

        $component = Livewire::test(ScannerProduct::class)
            ->call('lookupProduct', self::BARCODE)
            ->call('resetProduct');

        $component
            ->assertSet('product', null)
            ->assertSet('error', null)
            ->assertSet('form.barcode', '')
            ->assertSee('data-scanner-empty', false)
            ->assertDontSeeText('Opnieuw scannen');
    }

    public function test_known_nova_group_is_shown_without_estimate_label(): void
    {
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct(
            estimatedFields: [],
            extra: ['nova_group' => 4],
        ))]);

        $component = Livewire::test(ScannerProduct::class)->call('lookupProduct', self::BARCODE);

        $component
            ->assertSet('product.nova', ['group' => 4, 'estimated' => false, 'confidence' => null, 'reasons' => []])
            ->assertSeeText('Groep 4 · Ultrabewerkt')
            ->assertDontSeeText('Geschat');
    }

    public function test_estimated_nova_group_is_marked_as_estimated(): void
    {
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct(
            estimatedFields: ['nova_group'],
            extra: ['nova_group' => 1, 'nova_confidence' => 0.82, 'nova_reasons' => [
                ['kind' => 'ingredient', 'value' => 'en:milk', 'label' => 'melk'],
                ['kind' => 'additives', 'value' => '0', 'label' => 'geen E-nummers'],
            ]],
        ))]);

        $component = Livewire::test(ScannerProduct::class)->call('lookupProduct', self::BARCODE);

        $component
            ->assertSet('product.nova', ['group' => 1, 'estimated' => true, 'confidence' => 0.82, 'reasons' => ['melk', 'geen E-nummers']])
            ->assertSeeText('Groep 1 · Onbewerkt')
            ->assertSeeText('Deze groep ontbreekt in Open Food Facts en is voorspeld door ons model.')
            ->assertSeeText(['Het model is hier 82% zeker van.', 'Waar het model vooral op let', 'melk', 'geen E-nummers']);
    }

    public function test_missing_or_invalid_nova_group_shows_unknown(): void
    {
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct(
            estimatedFields: ['nova_group'],
            extra: ['nova_group' => 7],
        ))]);

        $component = Livewire::test(ScannerProduct::class)->call('lookupProduct', self::BARCODE);

        $component
            ->assertSet('product.nova', ['group' => null, 'estimated' => false, 'confidence' => null, 'reasons' => []])
            ->assertSeeText('De NOVA-groep van dit product is niet bekend.');
    }

    /**
     * Mirrors the response of the Python `/barcode` endpoint.
     *
     * @param  array<string, float|null>  $nutriments  Overrides for the default nutriments.
     * @param  list<string>  $estimatedFields  Open Food Facts keys estimated by the model.
     * @param  array<string, mixed>  $extra  Extra top-level fields, such as `nova_group`.
     * @return array<string, mixed>
     */
    private function pythonProduct(array $nutriments = [], array $estimatedFields = ['proteins_100g'], array $extra = []): array
    {
        return [
            'code' => self::BARCODE,
            'product_name' => 'Testpasta',
            'categories_tags' => ['en:pastas'],
            'nutriments' => [
                'carbohydrates_100g' => 70.0,
                'energy-kcal_100g' => 350.0,
                'fat_100g' => 1.5,
                'fiber_100g' => 3.0,
                'proteins_100g' => 12.5,
                'salt_100g' => 0.01,
                'saturated-fat_100g' => 0.3,
                'sodium_100g' => 0.004,
                'sugars_100g' => 3.5,
                ...$nutriments,
            ],
            'estimated_fields' => $estimatedFields,
            ...$extra,
        ];
    }
}

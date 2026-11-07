<?php

declare(strict_types=1);

namespace Tests\Feature\Livewire;

use App\Livewire\ProductSearch;
use App\Models\User;
use App\Services\PythonServiceException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

final class ProductSearchTest extends TestCase
{
    private const string PYTHON_URL = 'http://python.test';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.python_api.url', self::PYTHON_URL);
        Http::preventStrayRequests();
    }

    public function test_products_page_renders_the_search_component(): void
    {
        $this->withoutVite();

        $response = $this->actingAs(User::factory()->make())->get(route('products.index'));

        $response->assertOk()->assertSeeLivewire(ProductSearch::class);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('products.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_search_shows_python_results_in_the_returned_order(): void
    {
        Http::fake([self::PYTHON_URL.'/products/search*' => Http::response([
            $this->pythonProduct('8711111111111', 'Yoghurt naturel', total: 82, categories: ['en:yogurts', 'en:breakfast-foods']),
            $this->pythonProduct('8722222222222', 'Yoghurt aardbei', total: 41),
            $this->pythonProduct('8733333333333', 'Yoghurt drank', total: null),
        ])]);

        $component = Livewire::test(ProductSearch::class)
            ->set('form.searchTerm', 'yoghurt')
            ->call('search');

        $component
            ->assertSet('error', null)
            ->assertSeeTextInOrder(['Yoghurt naturel', 'Yoghurt aardbei', 'Yoghurt drank'])
            ->assertSeeText('Goed')
            ->assertSeeText('Matig')
            ->assertSeeText('Geen score')
            ->assertSeeTextInOrder(['Yogurts', 'Breakfast foods'])
            ->assertSeeText('Toevoegen aan mijn producten');
        Http::assertSent(fn (Request $request): bool => $request->url() === self::PYTHON_URL.'/products/search?q=yoghurt');
    }

    public function test_category_pill_searches_python_with_the_selected_category(): void
    {
        Http::fake([self::PYTHON_URL.'/products/search*' => Http::response([
            $this->pythonProduct('8711111111111', 'Yoghurt naturel', total: 82),
        ])]);

        Livewire::test(ProductSearch::class)
            ->set('form.searchTerm', 'yoghurt')
            ->call('search')
            ->call('searchCategory', 'yogurts')
            ->assertSet('category', 'yogurts')
            ->assertSeeText('Yoghurt naturel');

        Http::assertSent(fn (Request $request): bool => $request->url() === self::PYTHON_URL.'/products/search?q=yoghurt&category=yogurts'
        );
    }

    public function test_search_result_can_be_added_to_the_users_catalog(): void
    {
        $user = User::factory()->create();
        Http::fake([
            self::PYTHON_URL.'/products/search*' => Http::response([$this->pythonProduct('8711111111111', 'Yoghurt naturel', 82)]),
            self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct('8711111111111', 'Yoghurt naturel', 82)),
        ]);

        Livewire::actingAs($user)
            ->test(ProductSearch::class)
            ->set('form.searchTerm', 'yoghurt')
            ->call('search')
            ->call('addToCatalog', '8711111111111')
            ->assertSet('savedBarcodes', ['8711111111111']);

        $product = $user->products()->where('barcode', '8711111111111')->firstOrFail();
        $this->assertNotSame('8711111111111', (string) $product->getKey());
        $this->assertSame('Yoghurt naturel', $product->name);

        $product->delete();
        $user->delete();
    }

    public function test_saved_products_are_listed_and_marked_as_saved_in_search_results(): void
    {
        $user = User::factory()->create();
        $product = $user->products()->create(['barcode' => '8711111111111', 'name' => 'Yoghurt naturel']);
        Http::fake([self::PYTHON_URL.'/products/search*' => Http::response([$this->pythonProduct('8711111111111', 'Yoghurt naturel', 82)])]);

        $component = Livewire::actingAs($user)->test(ProductSearch::class);

        $component->assertSet('savedBarcodes', ['8711111111111'])
            ->assertSeeText(['Mijn producten', 'Yoghurt naturel'])
            ->set('form.searchTerm', 'yoghurt')
            ->call('search')
            ->assertSeeText('Bewaard')
            ->assertDontSeeText('Toevoegen aan mijn producten');

        $product->delete();
        $user->delete();
    }

    public function test_search_without_results_shows_empty_message(): void
    {
        Http::fake([self::PYTHON_URL.'/products/search*' => Http::response([])]);

        $component = Livewire::test(ProductSearch::class)
            ->set('form.searchTerm', 'onbekendproduct')
            ->call('search');

        $component->assertSet('products', [])->assertSeeText('Geen producten gevonden.');
    }

    public function test_too_short_search_term_is_rejected_without_calling_python(): void
    {
        Http::fake([self::PYTHON_URL.'/products/search*' => Http::response([])]);

        $component = Livewire::test(ProductSearch::class)
            ->set('form.searchTerm', 'y')
            ->call('search');

        $component->assertHasErrors(['form.searchTerm' => 'min'])->assertSet('products', null);
        Http::assertNothingSent();
    }

    public function test_python_error_shows_unavailable_message_and_reports_it(): void
    {
        Exceptions::fake();
        Http::fake([self::PYTHON_URL.'/products/search*' => Http::response('Internal Server Error', 500)]);

        $component = Livewire::test(ProductSearch::class)
            ->set('form.searchTerm', 'yoghurt')
            ->call('search');

        $component->assertSet('error', 'De producten konden niet worden opgehaald. Probeer het later opnieuw.');
        Exceptions::assertReported(PythonServiceException::class);
    }

    public function test_search_keeps_the_search_term_in_the_url_and_product_links(): void
    {
        $this->fakeYoghurtSearch();

        $component = Livewire::test(ProductSearch::class)
            ->set('form.searchTerm', 'yoghurt')
            ->call('search');

        $component
            ->assertSet('query', 'yoghurt')
            ->assertSee(route('products.show', ['8711111111111', 'q' => 'yoghurt']));
    }

    public function test_going_back_shows_the_last_results_without_searching_again(): void
    {
        $this->fakeYoghurtSearch();

        Livewire::test(ProductSearch::class)
            ->set('form.searchTerm', 'yoghurt')
            ->call('search');

        $component = Livewire::withQueryParams(['q' => 'yoghurt'])->test(ProductSearch::class);

        $component
            ->assertSet('form.searchTerm', 'yoghurt')
            ->assertSeeTextInOrder(['Yoghurt naturel', 'Yoghurt aardbei', 'Yoghurt drank']);
        Http::assertSentCount(1);
    }

    public function test_search_term_in_the_url_searches_when_nothing_was_saved(): void
    {
        $this->fakeYoghurtSearch();

        $component = Livewire::withQueryParams(['q' => 'yoghurt'])->test(ProductSearch::class);

        $component->assertSeeTextInOrder(['Yoghurt naturel', 'Yoghurt aardbei', 'Yoghurt drank']);
        Http::assertSentCount(1);
    }

    public function test_too_short_search_term_in_the_url_is_not_searched(): void
    {
        $this->fakeYoghurtSearch();

        $component = Livewire::withQueryParams(['q' => 'y'])->test(ProductSearch::class);

        $component->assertSet('form.searchTerm', 'y')->assertSet('products', null);
        Http::assertNothingSent();
    }

    public function test_search_results_say_where_the_data_comes_from(): void
    {
        $this->fakeYoghurtSearch();

        $component = Livewire::test(ProductSearch::class)->assertDontSeeText('Deze gegevens komen uit Open Food Facts');

        $component->set('form.searchTerm', 'yoghurt')->call('search')
            ->assertSeeText('Deze gegevens komen uit Open Food Facts, een database die door gebruikers wordt aangevuld.')
            ->assertSeeText('Producten kunnen daardoor dubbel voorkomen of onjuiste gegevens bevatten, en ontbrekende waarden schatten we zelf in.')
            ->assertSee('href="https://world.openfoodfacts.org"', false);
    }

    private function fakeYoghurtSearch(): void
    {
        Http::fake([self::PYTHON_URL.'/products/search*' => Http::response([
            $this->pythonProduct('8711111111111', 'Yoghurt naturel', total: 82),
            $this->pythonProduct('8722222222222', 'Yoghurt aardbei', total: 41),
            $this->pythonProduct('8733333333333', 'Yoghurt drank', total: null),
        ])]);
    }

    public function test_multi_word_category_is_sent_as_its_tag(): void
    {
        Http::fake([self::PYTHON_URL.'/products/search*' => Http::response([
            $this->pythonProduct('8711111111111', 'Yoghurt naturel', total: 82, categories: ['en:plain-yogurts']),
        ])]);

        Livewire::test(ProductSearch::class)
            ->set('form.searchTerm', 'yoghurt')
            ->call('search')
            ->assertSeeText('Plain yogurts')
            ->call('searchCategory', 'plain-yogurts')
            ->assertSet('category', 'plain-yogurts');

        Http::assertSent(fn (Request $request): bool => $request->url() === self::PYTHON_URL.'/products/search?q=yoghurt&category=plain-yogurts');
    }

    public function test_category_pills_use_the_dutch_category_name(): void
    {
        Http::fake([self::PYTHON_URL.'/products/search*' => Http::response([
            $this->pythonProduct('8711111111111', 'Yoghurt naturel', total: 82, categories: ['en:plain-yogurts', 'en:dairies'], categoryNames: ['en:plain-yogurts' => 'Natuurlijke yoghurt']),
        ])]);

        Livewire::test(ProductSearch::class)
            ->set('form.searchTerm', 'yoghurt')
            ->call('search')
            ->assertSeeText('Natuurlijke yoghurt')
            ->assertDontSeeText('Plain yogurts')
            ->assertSeeText('Dairies');
    }

    /**
     * Mirrors one result of the Python `/products/search` endpoint.
     *
     * @return array<string, mixed>
     */
    private function pythonProduct(string $barcode, string $name, ?int $total, array $categories = ['en:yogurts'], array $categoryNames = []): array
    {
        return [
            'code' => $barcode,
            'product_name' => $name,
            'categories_tags' => $categories,
            'category_names' => $categoryNames,
            'nutriments' => [
                'energy-kcal_100g' => 60.0,
                'proteins_100g' => 4.0,
                'carbohydrates_100g' => 5.0,
                'fat_100g' => 3.0,
                'sugars_100g' => 5.0,
                'salt_100g' => 0.1,
            ],
            'estimated_fields' => [],
            'prep_score' => [
                'version' => '1.0',
                'status' => $total === null ? 'insufficient_data' : 'ok',
                'total' => $total,
                'based_on_estimates' => false,
                'health' => ['score' => $total, 'factors' => []],
                'price' => ['status' => 'not_used', 'score' => null],
            ],
        ];
    }
}

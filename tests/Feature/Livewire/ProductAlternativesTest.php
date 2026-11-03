<?php

declare(strict_types=1);

namespace Tests\Feature\Livewire;

use App\Enums\ProductInteractionType;
use App\Livewire\ProductAlternatives;
use App\Models\Product;
use App\Models\ProductInteraction;
use App\Models\User;
use App\Services\PythonServiceException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

final class ProductAlternativesTest extends TestCase
{
    private const string PYTHON_URL = 'http://python.test';

    private const string BARCODE = '8712800032359';

    private const string ALTERNATIVE = '54025349';

    private const string SECOND_ALTERNATIVE = '8718166011007';

    /** @var list<string> */
    private array $userIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.python_api.url', self::PYTHON_URL);
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        ProductInteraction::query()->whereIn('user_id', $this->userIds)->delete();
        Product::query()->whereIn('barcode', [self::ALTERNATIVE, self::SECOND_ALTERNATIVE])->delete();
        User::query()->whereIn('id', $this->userIds)->delete();

        parent::tearDown();
    }

    public function test_alternatives_are_shown_with_why_they_score_better_and_recorded_as_shown(): void
    {
        $user = $this->createUser();
        $this->fakeAlternatives();

        $component = Livewire::actingAs($user)->test(ProductAlternatives::class, ['barcode' => self::BARCODE]);

        $component
            ->assertSeeText(['Slimmere alternatieven', 'INEX Halfvolle Yoghurt', 'Inex · zelfde categorie: Natuurlijke yoghurt', '+17'])
            ->assertSeeText(['Bewerking (NOVA)', 'NOVA-groep 3 → 1', '+30 punten'])
            ->assertSeeText(['Suikers', '4 → 6 g per 100 g', 'Onbewerkt product: natuurlijke suikers tellen niet mee.', '+3 punten'])
            ->assertSeeText('Volle Yoghurt')
            ->assertSeeText(['minstens 10 punten hoger', 'Een geschatte waarde is dus nooit de enige reden.']);
        $this->assertSame(
            [self::ALTERNATIVE, self::SECOND_ALTERNATIVE],
            $user->productInteractions()->where('type', ProductInteractionType::AlternativeShown)->where('source_barcode', self::BARCODE)->pluck('barcode')->all(),
        );
    }

    public function test_limit_shows_only_the_best_alternative(): void
    {
        $this->fakeAlternatives();

        $component = Livewire::test(ProductAlternatives::class, ['barcode' => self::BARCODE, 'limit' => 1]);

        $component->assertSeeText(['Slimmer alternatief', 'INEX Halfvolle Yoghurt'])->assertDontSeeText('Volle Yoghurt');
    }

    #[TestWith(['none_found', 'Er is geen duidelijk gunstiger product gevonden in dezelfde categorie.'])]
    #[TestWith(['no_score', 'Dit product heeft geen Prep-score, dus we kunnen het niet vergelijken.'])]
    #[TestWith(['no_category', 'Dit product heeft geen categorie, dus we kunnen het niet vergelijken.'])]
    public function test_explains_why_there_is_no_alternative(string $status, string $message): void
    {
        Http::fake([self::PYTHON_URL.'/products/alternatives*' => Http::response(['status' => $status, 'categories' => [], 'alternatives' => []])]);

        $component = Livewire::test(ProductAlternatives::class, ['barcode' => self::BARCODE]);

        $component->assertSet('alternatives', [])->assertSeeText($message);
    }

    public function test_unreachable_python_service_shows_a_message_and_reports_it(): void
    {
        Exceptions::fake();
        Http::fake([self::PYTHON_URL.'/products/alternatives*' => Http::failedConnection()]);

        $component = Livewire::test(ProductAlternatives::class, ['barcode' => self::BARCODE]);

        $component->assertSeeText('Alternatieven konden niet worden opgehaald. Probeer het later opnieuw.');
        Exceptions::assertReported(PythonServiceException::class);
    }

    public function test_alternatives_are_cached_per_barcode(): void
    {
        $this->fakeAlternatives();

        Livewire::test(ProductAlternatives::class, ['barcode' => self::BARCODE]);
        Livewire::test(ProductAlternatives::class, ['barcode' => self::BARCODE]);

        Http::assertSentCount(1);
    }

    public function test_opening_an_alternative_records_it_and_shows_its_details(): void
    {
        $user = $this->createUser();
        $this->fakeAlternatives();

        $component = Livewire::actingAs($user)->test(ProductAlternatives::class, ['barcode' => self::BARCODE]);

        $component->call('openAlternative', self::ALTERNATIVE)->assertRedirect(route('products.show', self::ALTERNATIVE));
        $this->assertTrue($user->productInteractions()->where('type', ProductInteractionType::AlternativeOpened)->where('barcode', self::ALTERNATIVE)->exists());
    }

    public function test_saving_an_alternative_adds_it_to_the_users_products_and_records_it(): void
    {
        $user = $this->createUser();
        $this->fakeAlternatives();
        Http::fake([self::PYTHON_URL.'/barcode*' => Http::response($this->pythonProduct(self::ALTERNATIVE, 'INEX Halfvolle Yoghurt', 100))]);

        $component = Livewire::actingAs($user)->test(ProductAlternatives::class, ['barcode' => self::BARCODE]);

        $component->call('saveAlternative', self::ALTERNATIVE)->assertSet('savedBarcodes', [self::ALTERNATIVE]);
        $this->assertTrue($user->fresh()->products()->where('barcode', self::ALTERNATIVE)->exists());
        $this->assertTrue($user->productInteractions()->where('type', ProductInteractionType::AlternativeSaved)->where('barcode', self::ALTERNATIVE)->exists());
    }

    public function test_products_that_were_not_shown_cannot_be_opened_or_saved(): void
    {
        $user = $this->createUser();
        $this->fakeAlternatives();

        $component = Livewire::actingAs($user)->test(ProductAlternatives::class, ['barcode' => self::BARCODE, 'limit' => 1]);

        $component->call('openAlternative', self::SECOND_ALTERNATIVE)->assertNoRedirect()
            ->call('saveAlternative', self::SECOND_ALTERNATIVE)->assertSet('savedBarcodes', []);
        $this->assertFalse($user->productInteractions()->whereIn('type', [ProductInteractionType::AlternativeOpened, ProductInteractionType::AlternativeSaved])->exists());
        Http::assertSentCount(1);
    }

    public function test_guests_see_alternatives_but_cannot_save_them(): void
    {
        $this->fakeAlternatives();

        $component = Livewire::test(ProductAlternatives::class, ['barcode' => self::BARCODE]);

        $component->assertSeeText('INEX Halfvolle Yoghurt')->call('saveAlternative', self::ALTERNATIVE)->assertForbidden();
        $this->assertSame(0, ProductInteraction::query()->where('source_barcode', self::BARCODE)->count());
    }

    private function createUser(): User
    {
        $user = User::factory()->create();
        $this->userIds[] = (string) $user->getKey();

        return $user;
    }

    private function fakeAlternatives(): void
    {
        Http::fake([self::PYTHON_URL.'/products/alternatives*' => Http::response([
            'status' => 'ok',
            'categories' => [['tag' => 'en:plain-yogurts', 'name' => 'Natuurlijke yoghurt']],
            'alternatives' => [
                $this->pythonAlternative(self::ALTERNATIVE, 'INEX Halfvolle Yoghurt', 'Inex'),
                $this->pythonAlternative(self::SECOND_ALTERNATIVE, 'Volle Yoghurt', 'Arla'),
            ],
            'product' => $this->pythonProduct(self::BARCODE, 'Halfvolle Yoghurt', 83),
        ])]);
    }

    /**
     * Mirrors one alternative of the Python `/products/alternatives` endpoint.
     *
     * @return array<string, mixed>
     */
    private function pythonAlternative(string $barcode, string $name, string $brand): array
    {
        return [
            ...$this->pythonProduct($barcode, $name, 100),
            'brands' => [$brand],
            'comparison' => [
                'category' => 'en:plain-yogurts',
                'category_name' => 'Natuurlijke yoghurt',
                'score_difference' => 17,
                'similarity' => 0.76,
                'reasons' => [
                    ['key' => 'nova', 'original_value' => 3, 'alternative_value' => 1, 'points_difference' => 30, 'estimated' => false, 'note' => null],
                    ['key' => 'sugars', 'original_value' => 4, 'alternative_value' => 6, 'points_difference' => 3, 'estimated' => false, 'note' => 'natural_sugars'],
                ],
            ],
        ];
    }

    /**
     * Mirrors a product of the Python `/barcode` endpoint.
     *
     * @return array<string, mixed>
     */
    private function pythonProduct(string $barcode, string $name, int $total): array
    {
        return [
            'code' => $barcode,
            'product_name' => $name,
            'brands' => [],
            'categories_tags' => ['en:yogurts', 'en:plain-yogurts'],
            'nutriments' => ['proteins_100g' => 3.5, 'sugars_100g' => 4.0],
            'estimated_fields' => [],
            'nova_group' => 1,
            'prep_score' => [
                'total' => $total,
                'based_on_estimates' => false,
                'health' => ['score' => $total, 'factors' => []],
                'price' => ['status' => 'not_used', 'score' => null],
            ],
        ];
    }
}

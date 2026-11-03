<?php

declare(strict_types=1);

namespace Tests\Feature\Livewire;

use App\Enums\ProductInteractionType;
use App\Livewire\ProductRecommendations;
use App\Models\ProductInteraction;
use App\Models\User;
use App\Services\PythonServiceException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

final class ProductRecommendationsTest extends TestCase
{
    private const string PYTHON_URL = 'http://python.test';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.python_api.url', self::PYTHON_URL);
        Http::preventStrayRequests();
        $this->user = User::factory()->create();
    }

    protected function tearDown(): void
    {
        ProductInteraction::query()->where('user_id', $this->user->getKey())->delete();
        $this->user->delete();

        parent::tearDown();
    }

    public function test_recorded_interactions_are_sent_and_recommendations_shown(): void
    {
        $this->user->recordInteraction(ProductInteractionType::ProductScanned, '8712800032359');
        Http::fake([self::PYTHON_URL.'/recommendations' => Http::response(['recommendations' => [
            ['code' => '54025349', 'product_name' => 'INEX Halfvolle Yoghurt', 'brands' => ['Inex'], 'strategy' => 'popular', 'prep_score' => ['total' => 100, 'health' => ['factors' => []]]],
        ]])]);

        $component = Livewire::actingAs($this->user)->test(ProductRecommendations::class);

        $component->assertSeeText(['Aanbevolen voor jou', 'INEX Halfvolle Yoghurt', 'Inex · Populair'])
            ->assertSee(route('products.show', '54025349'));
        Http::assertSent(fn (Request $request): bool => $request['user_id'] === (string) $this->user->getKey()
            && in_array(['user_id' => (string) $this->user->getKey(), 'barcode' => '8712800032359', 'kind' => 'product_scanned'], $request['interactions'], true));
    }

    public function test_unreachable_recommender_shows_a_message_and_reports_it(): void
    {
        Exceptions::fake();
        Http::fake([self::PYTHON_URL.'/recommendations' => Http::failedConnection()]);

        $component = Livewire::actingAs($this->user)->test(ProductRecommendations::class);

        $component->assertSeeText('Aanbevelingen konden niet worden opgehaald. Probeer het later opnieuw.');
        Exceptions::assertReported(PythonServiceException::class);
    }
}

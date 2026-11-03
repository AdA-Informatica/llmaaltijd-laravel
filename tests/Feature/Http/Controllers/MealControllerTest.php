<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers;

use App\Livewire\MealForm;
use App\Models\Meal;
use App\Models\Product;
use App\Models\User;
use Tests\TestCase;

final class MealControllerTest extends TestCase
{
    private User $user;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Meal::query()->delete();
        Product::query()->delete();
        $this->user = User::factory()->create();
        $this->product = $this->user->products()->create([
            'barcode' => '8711111111111',
            'name' => 'Tacoschelpen',
            'categories' => ['Tortillas'],
            'ingredients_text' => 'Mais, water',
            'nova_groups' => 2,
            'nutrients' => ['energy' => ['value' => 300, 'unit' => 'kcal', 'estimated' => false]],
            'prep_score' => ['total' => 80, 'price_status' => 'not_used'],
        ]);
        $this->actingAs($this->user);
    }

    protected function tearDown(): void
    {
        Meal::query()->delete();
        Product::query()->delete();
        $this->user->delete();

        parent::tearDown();
    }

    public function test_index_renders_saved_meals(): void
    {
        Meal::factory()->for($this->user)->create(['name' => 'Groentelasagne']);

        $response = $this->get(route('meals.index'));

        $response->assertOk()->assertSeeText('Groentelasagne');
    }

    public function test_valid_payload_creates_a_meal(): void
    {
        $response = $this->post(route('meals.store'), $this->mealPayload());

        $meal = Meal::query()->firstOrFail();
        $response->assertRedirectToRoute('meals.index')->assertSessionHas('status', 'Maaltijd aangemaakt.');
        $this->assertSame('Tacoavond', $meal->name);
        $this->assertSame(4, $meal->servings);
        $this->assertSame([
            ['product_id' => (string) $this->product->getKey(), 'name' => 'Tacoschelpen', 'amount' => 12, 'unit' => 'g'],
        ], $meal->products);
        $this->assertNotSame('8711111111111', (string) $this->product->getKey());
    }

    public function test_valid_payload_updates_a_meal(): void
    {
        $meal = Meal::factory()->for($this->user)->create(['name' => 'Oude naam']);

        $response = $this->put(route('meals.update', $meal), $this->mealPayload([
            'name' => 'Nieuwe naam',
            'servings' => 2,
        ]));

        $updatedMeal = $meal->fresh();
        $response->assertRedirectToRoute('meals.index')->assertSessionHas('status', 'Maaltijd bijgewerkt.');
        $this->assertSame('Nieuwe naam', $updatedMeal->name);
        $this->assertSame(2, $updatedMeal->servings);
    }

    public function test_create_form_lists_products_owned_by_the_user(): void
    {
        $response = $this->get(route('meals.create'));

        $response->assertOk()
            ->assertSeeLivewire(MealForm::class)
            ->assertSee('Tacoschelpen', false)
            ->assertSee('8711111111111', false);
    }

    public function test_meal_cannot_reference_another_users_product(): void
    {
        $otherUser = User::factory()->create();
        $otherProduct = $otherUser->products()->create([
            'barcode' => '8722222222222',
            'name' => 'Anders product',
        ]);

        $response = $this->post(route('meals.store'), $this->mealPayload([
            'ingredient_product_id_0' => (string) $otherProduct->getKey(),
        ]));

        $response->assertSessionHasErrors('ingredients.0.product_id');
        $otherProduct->delete();
        $otherUser->delete();
    }

    public function test_destroy_removes_the_meal(): void
    {
        $meal = Meal::factory()->for($this->user)->create();

        $response = $this->delete(route('meals.destroy', $meal));

        $response->assertRedirectToRoute('meals.index')->assertSessionHas('status', 'Maaltijd verwijderd.');
        $this->assertModelMissing($meal);
    }

    public function test_invalid_payload_returns_dutch_validation_errors(): void
    {
        $response = $this->post(route('meals.store'));

        $response->assertSessionHasErrors([
            'name' => 'Vul een naam voor de maaltijd in.',
            'servings' => 'Vul het aantal porties in.',
            'prep_day' => 'Kies een voorbereidingsdag.',
            'ingredients' => 'Voeg minimaal één ingrediënt toe.',
        ]);
        $this->assertSame(0, Meal::query()->count());
    }

    /** @return array<string, int|string> */
    private function mealPayload(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Tacoavond',
            'servings' => 4,
            'prep_day' => 'Friday',
            'ingredient_product_id_0' => (string) $this->product->getKey(),
            'ingredient_quantity_0' => 12,
            'ingredient_unit_0' => 'g',
        ], $overrides);
    }
}

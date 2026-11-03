<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Tests\TestCase;

final class MealCreationTest extends TestCase
{
    private User $user;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->product = $this->user->products()->create(['barcode' => '8711111111111', 'name' => 'Tomaat']);
        $this->actingAs($this->user);
    }

    protected function tearDown(): void
    {
        $this->user->weekMenus()->delete();
        $this->user->meals()->delete();
        $this->product->delete();
        $this->user->delete();

        parent::tearDown();
    }

    public function test_meal_ingredients_are_per_portion_and_scaled_by_week_menu_portions(): void
    {
        $response = $this->post(route('meals.store'), [
            'name' => 'Tomatensoep',
            'ingredient_product_id_0' => (string) $this->product->getKey(),
            'ingredient_quantity_0' => 200,
            'ingredient_unit_0' => 'g',
        ]);

        $response->assertRedirectToRoute('meals.index')->assertSessionHasNoErrors();
        $meal = $this->user->meals()->sole();
        $this->assertSame('Tomaat', $meal->products[0]['name']);

        $response = $this->post(route('meals.weeks.store'), [
            'week_start' => '2026-11-02',
            'prep_date' => '2026-11-01',
            'entries' => [['day' => 1, 'meal_id' => (string) $meal->getKey(), 'servings' => 3]],
        ]);

        $response->assertSessionHasNoErrors();
        $week = $this->user->weekMenus()->sole();
        $product = $week->mealsForDate('2026-11-02')->sole()['products'][0];
        $this->assertSame('2026-11-01', $week->prep_date);
        $this->assertSame((string) $this->product->getKey(), $product['product_id']);
        $this->assertSame('Tomaat', $product['name']);
        $this->assertSame(600.0, $product['amount']);
    }

    public function test_meal_creation_ignores_submitted_portions_and_prep_day(): void
    {
        $response = $this->post(route('meals.store'), [
            'name' => 'Tomatensoep',
            'servings' => 8,
            'prep_day' => 'Friday',
            'ingredient_product_id_0' => (string) $this->product->getKey(),
            'ingredient_quantity_0' => 200,
            'ingredient_unit_0' => 'g',
        ]);

        $response->assertSessionHasNoErrors();
        $attributes = $this->user->meals()->sole()->getAttributes();
        $this->assertArrayNotHasKey('servings', $attributes);
        $this->assertArrayNotHasKey('prep_day', $attributes);
    }

    public function test_meal_creation_requires_an_ingredient_but_no_portions_or_prep_day(): void
    {
        $response = $this->post(route('meals.store'), ['name' => 'Tomatensoep']);

        $response->assertSessionHasErrors('ingredients')->assertSessionDoesntHaveErrors(['servings', 'prep_day']);
        $this->assertSame(0, $this->user->meals()->count());
    }
}

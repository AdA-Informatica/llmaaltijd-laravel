<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

final class MealCreationTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    protected function tearDown(): void
    {
        $this->user->weekMenus()->delete();
        $this->user->meals()->delete();
        $this->user->delete();

        parent::tearDown();
    }

    public function test_meal_can_be_saved_without_planning_fields_and_scaled_in_a_week_menu(): void
    {
        $response = $this->post(route('meals.store'), [
            'name' => 'Tomatensoep',
            'ingredient_label_0' => 'Tomaat',
            'ingredient_quantity_0' => 200,
            'ingredient_unit_0' => 'g',
        ]);

        $response->assertRedirectToRoute('meals.index')->assertSessionHasNoErrors();
        $meal = $this->user->meals()->sole();
        $this->assertSame(1, $meal->servings);
        $this->assertNull($meal->prep_day);
        $this->assertSame('Tomatensoep', $meal->name);
        $this->assertSame(200.0, (float) $meal->ingredients[0]['quantity']);

        $response = $this->post(route('meals.weeks.store'), [
            'week_start' => '2026-11-02',
            'prep_date' => '2026-11-01',
            'entries' => [['day' => 1, 'meal_id' => (string) $meal->getKey(), 'servings' => 3]],
        ]);

        $response->assertSessionHasNoErrors();
        $week = $this->user->weekMenus()->sole();
        $this->assertSame('2026-11-01', $week->prep_date);
        $this->assertSame(600.0, $week->mealsForDate('2026-11-02')->sole()['ingredients'][0]['quantity']);
    }

    public function test_meal_creation_ignores_submitted_planning_fields(): void
    {
        $response = $this->post(route('meals.store'), [
            'name' => 'Tomatensoep',
            'servings' => 8,
            'prep_day' => 'Friday',
            'ingredients' => [['label' => 'Tomaat', 'quantity' => 200, 'unit' => 'g']],
        ]);

        $response->assertSessionHasNoErrors();
        $meal = $this->user->meals()->sole();
        $this->assertSame(1, $meal->servings);
        $this->assertNull($meal->prep_day);
    }

    public function test_meal_creation_still_requires_an_ingredient(): void
    {
        $response = $this->post(route('meals.store'), ['name' => 'Tomatensoep']);

        $response->assertSessionHasErrors('ingredients')->assertSessionDoesntHaveErrors(['servings', 'prep_day']);
        $this->assertSame(0, $this->user->meals()->count());
    }
}

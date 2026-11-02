<?php

declare(strict_types=1);

namespace Tests\Feature\Livewire;

use App\Livewire\MealForm;
use App\Models\Meal;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

final class MealFormTest extends TestCase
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
            'nova_groups' => 2,
            'nutrients' => [
                'energy' => ['value' => 300, 'unit' => 'kcal', 'estimated' => false],
                'protein' => ['value' => 10, 'unit' => 'g', 'estimated' => true],
            ],
        ]);
    }

    protected function tearDown(): void
    {
        Meal::query()->delete();
        Product::query()->delete();
        $this->user->delete();

        parent::tearDown();
    }

    public function test_form_updates_and_saves_total_nutriments(): void
    {
        Livewire::actingAs($this->user)
            ->test(MealForm::class)
            ->set('name', 'Tacoavond')
            ->set('servings', '2')
            ->set('prepDay', 'Friday')
            ->set('ingredients.0.product_id', (string) $this->product->getKey())
            ->set('ingredients.0.quantity', '50')
            ->assertSeeText('150,00 kcal')
            ->assertSeeText('5,00 g')
            ->call('save')
            ->assertRedirect(route('meals.index'));

        $meal = $this->user->meals()->firstOrFail();

        $this->assertEqualsWithDelta(150.0, $meal->nutriments['energy']['value'], 0.001);
        $this->assertEqualsWithDelta(5.0, $meal->nutriments['protein']['value'], 0.001);
        $this->assertTrue($meal->nutriments['protein']['estimated']);
    }

    public function test_form_can_add_and_remove_ingredient_rows(): void
    {
        Livewire::actingAs($this->user)
            ->test(MealForm::class)
            ->call('addIngredient')
            ->assertSet('ingredients.1.product_id', '')
            ->call('removeIngredient', 0)
            ->assertSet('ingredients', [['product_id' => '', 'quantity' => '', 'unit' => 'g']])
            ->call('removeIngredient', 0)
            ->assertSet('ingredients', [['product_id' => '', 'quantity' => '', 'unit' => 'g']]);
    }

    public function test_edit_page_loads_the_meal_into_the_livewire_form(): void
    {
        $meal = $this->user->meals()->create([
            'name' => 'Oude maaltijd',
            'servings' => 2,
            'prep_day' => 'Friday',
            'products' => [[
                'product_id' => (string) $this->product->getKey(),
                'name' => $this->product->name,
                'amount' => 50,
                'unit' => 'g',
            ]],
        ]);

        $this->actingAs($this->user)
            ->get(route('meals.edit', $meal))
            ->assertOk()
            ->assertSeeText('Tacoschelpen');

        Livewire::actingAs($this->user)
            ->test(MealForm::class, ['meal' => $meal])
            ->assertSet('name', 'Oude maaltijd')
            ->assertSet('ingredients.0.product_id', (string) $this->product->getKey());
    }

    public function test_form_rejects_a_product_owned_by_another_user(): void
    {
        $otherUser = User::factory()->create();
        $otherProduct = $otherUser->products()->create([
            'barcode' => '8722222222222',
            'name' => 'Anders product',
        ]);

        Livewire::actingAs($this->user)
            ->test(MealForm::class)
            ->set('name', 'Tacoavond')
            ->set('servings', '2')
            ->set('prepDay', 'Friday')
            ->set('ingredients.0.product_id', (string) $otherProduct->getKey())
            ->set('ingredients.0.quantity', '50')
            ->call('save')
            ->assertHasErrors(['ingredients.0.product_id']);

        $this->assertSame(0, $this->user->meals()->count());
        $otherProduct->delete();
        $otherUser->delete();
    }
}

<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Meal;
use App\Models\Product;
use App\Models\User;
use App\Services\MealNutrimentsCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class MealForm extends Component
{
    #[Locked]
    public ?string $mealId = null;

    public string $name = '';

    /** @var list<array{product_id: string, quantity: string, unit: string}> */
    public array $ingredients = [];

    public function mount(?Meal $meal = null): void
    {
        if ($meal === null) {
            return;
        }

        $meal = $this->user()->meals()->findOrFail($meal->getKey());
        $this->mealId = (string) $meal->getKey();
        $this->name = (string) $meal->name;
        $this->ingredients = collect($meal->products ?? [])
            ->map(fn (array $product): array => [
                'product_id' => (string) ($product['product_id'] ?? ''),
                'quantity' => (string) ($product['amount'] ?? ''),
                'unit' => (string) ($product['unit'] ?? 'g'),
            ])
            ->values()
            ->all();
    }

    /**
     * Accepts Dutch decimal commas ("1,5") in quantities.
     */
    public function updatedIngredients(mixed $value, string $key): void
    {
        if (str_ends_with($key, '.quantity') && is_string($value)) {
            data_set($this->ingredients, $key, str_replace(',', '.', trim($value)));
        }
    }

    public function addIngredient(): void
    {
        if (count($this->ingredients) >= 20) {
            return;
        }

        $this->ingredients[] = ['product_id' => '', 'quantity' => '', 'unit' => 'g'];
    }

    public function removeIngredient(int $index): void
    {
        if (! array_key_exists($index, $this->ingredients)) {
            return;
        }

        unset($this->ingredients[$index]);
        $this->ingredients = array_values($this->ingredients);
    }

    public function selectProduct(int $index, string $productId): void
    {
        if (! array_key_exists($index, $this->ingredients)) {
            return;
        }

        $productExists = $this->user()->products()->where('_id', $productId)->exists();

        if ($productExists) {
            $this->ingredients[$index]['product_id'] = $productId;
        }
    }

    public function removeProductFromCatalog(string $productId): void
    {
        $user = $this->user();
        $product = $user->products()->where('_id', $productId)->first();

        if (! $product instanceof Product) {
            return;
        }

        $user->products()->detach($product->getKey());

        foreach ($this->ingredients as $index => $ingredient) {
            if (($ingredient['product_id'] ?? null) === $productId) {
                $this->ingredients[$index]['product_id'] = '';
            }
        }
    }

    public function save(MealNutrimentsCalculator $calculator): void
    {
        $validated = $this->validate(
            [
                'name' => ['required', 'string', 'max:100'],
                'ingredients' => ['required', 'array', 'min:1', 'max:20'],
                'ingredients.*.product_id' => ['required', 'string', 'max:50'],
                'ingredients.*.quantity' => ['required', 'numeric', 'min:1', 'max:10000'],
                'ingredients.*.unit' => ['required', Rule::in(['g', 'ml'])],
            ],
            [
                'name.required' => __('messages.validation.meal_name_required'),
                'ingredients.required' => __('messages.validation.ingredients_required'),
                'ingredients.min' => __('messages.validation.ingredients_required'),
                'ingredients.*.product_id.required' => __('messages.validation.ingredient_product_required'),
                'ingredients.*.quantity.required' => __('messages.validation.ingredient_quantity_required'),
                'ingredients.*.quantity.numeric' => __('messages.validation.ingredient_quantity_numeric'),
                'ingredients.*.unit.required' => __('messages.validation.ingredient_unit_required'),
            ],
        );

        $user = $this->user();
        $products = $user->products()
            ->whereIn('_id', array_column($validated['ingredients'], 'product_id'))
            ->get()
            ->keyBy(fn (Product $product): string => (string) $product->getKey());

        $mealProducts = [];
        $ingredientsForCalculation = [];
        $hasInvalidProducts = false;

        foreach ($validated['ingredients'] as $index => $ingredient) {
            $this->resetValidation("ingredients.$index.product_id");
            $product = $products->get($ingredient['product_id']);

            if (! $product instanceof Product) {
                $this->addError("ingredients.$index.product_id", __('messages.validation.meal_product_invalid'));
                $hasInvalidProducts = true;

                continue;
            }

            $amount = (float) $ingredient['quantity'];
            $attributes = $product->getAttributes();
            $nutrients = $this->nutrients($product);

            $mealProducts[] = [
                'product_id' => (string) $product->getKey(),
                'name' => (string) ($attributes['name'] ?? ''),
                'amount' => $amount,
                'unit' => $ingredient['unit'],
            ];
            $ingredientsForCalculation[] = [
                'amount' => $amount,
                'nutrients' => $nutrients,
            ];
        }

        if ($hasInvalidProducts) {
            return;
        }

        $attributes = [
            'name' => trim($validated['name']),
            'products' => $mealProducts,
            'nutriments' => $calculator->total($ingredientsForCalculation),
        ];

        if ($this->mealId === null) {
            $user->meals()->create($attributes);
            $status = __('messages.meals.created');
        } else {
            $meal = $user->meals()->findOrFail($this->mealId);
            $meal->update($attributes);
            $status = __('messages.meals.updated');
        }

        session()->flash('status', $status);
        $this->redirect(route('meals.index'));
    }

    public function render(): View
    {
        $products = $this->user()->products()->orderBy('name')->get();
        $productsById = $products->keyBy(fn (Product $product): string => (string) $product->getKey());
        $productOptions = $products->map(fn (Product $product): array => [
            'id' => (string) $product->getKey(),
            'name' => (string) $product->name,
            'barcode' => (string) $product->barcode,
        ])->values()->all();
        $calculator = app(MealNutrimentsCalculator::class);
        $ingredientDetails = [];
        $ingredientsForCalculation = [];

        foreach ($this->ingredients as $index => $ingredient) {
            $product = $productsById->get($ingredient['product_id'] ?? '');
            $attributes = $product instanceof Product ? $product->getAttributes() : [];
            $amount = is_numeric($ingredient['quantity'] ?? null) ? (float) $ingredient['quantity'] : null;
            $nutrients = $product instanceof Product ? $this->nutrients($product) : [];

            $ingredientDetails[$index] = [
                'product' => $product instanceof Product ? [
                    'nova_groups' => $attributes['nova_groups'] ?? null,
                    'nova_estimated' => (bool) ($attributes['nova_estimated'] ?? false),
                ] : null,
                'nutrients' => $calculator->forAmount($nutrients, $amount),
            ];
            if ($product instanceof Product && $amount !== null) {
                $ingredientsForCalculation[] = ['amount' => $amount, 'nutrients' => $nutrients];
            }
        }

        return view('livewire.meal-form', [
            'products' => $products,
            'productsById' => $productsById,
            'productOptions' => $productOptions,
            'ingredientDetails' => $ingredientDetails,
            'totalNutriments' => $calculator->total($ingredientsForCalculation),
        ]);
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /** @return array<string, array{value: int|float|null, unit: string, estimated: bool}> */
    private function nutrients(Product $product): array
    {
        if (! array_key_exists('nutrients', $product->getAttributes())) {
            return [];
        }

        $nutrients = $product->nutrients;

        return is_array($nutrients) ? $nutrients : [];
    }
}

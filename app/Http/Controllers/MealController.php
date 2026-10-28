<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PrepDay;
use App\Http\Requests\SaveMealRequest;
use App\Models\Meal;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final readonly class MealController
{
    public function index(Request $request): View
    {
        return view('meals.index', [
            'meals' => $request->user()
                ->meals()
                ->latest('updated_at')
                ->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $meal = new Meal([
            'name' => '',
            'servings' => null,
            'prep_day' => null,
            'products' => [
                ['product_id' => '', 'name' => '', 'amount' => null, 'unit' => null],
            ],
        ]);

        return view('meals.create', [
            'meal' => $meal,
            'prepDays' => PrepDay::options(),
            'products' => $request->user()->products()->orderBy('name')->get(),
        ]);
    }

    public function store(SaveMealRequest $request): RedirectResponse
    {
        $attributes = $this->mealAttributes($request);
        $attributes['products'] = $this->ownedMealProducts($request, $attributes['products']);
        $attributes['nutriments'] = $this->totalNutriments($attributes['products']);
        $attributes['products'] = $this->mealProductSnapshots($attributes['products']);

        $meal = $request->user()
            ->meals()
            ->create($attributes);

        return redirect()
            ->route('meals.index')
            ->with('status', __('messages.meals.created'));
    }

    public function edit(Meal $meal, Request $request): View
    {
        $meal = $request->user()
            ->meals()
            ->findOrFail($meal->getKey());

        return view('meals.edit', [
            'meal' => $meal,
            'prepDays' => PrepDay::options(),
            'products' => $request->user()->products()->orderBy('name')->get(),
        ]);
    }

    public function update(SaveMealRequest $request, Meal $meal): RedirectResponse
    {
        $meal = $request->user()
            ->meals()
            ->findOrFail($meal->getKey());

        $attributes = $this->mealAttributes($request);
        $attributes['products'] = $this->ownedMealProducts($request, $attributes['products']);
        $attributes['nutriments'] = $this->totalNutriments($attributes['products']);
        $attributes['products'] = $this->mealProductSnapshots($attributes['products']);

        $meal->update($attributes);

        return redirect()
            ->route('meals.index')
            ->with('status', __('messages.meals.updated'));
    }

    public function destroy(Meal $meal, Request $request): RedirectResponse
    {
        $meal = $request->user()
            ->meals()
            ->findOrFail($meal->getKey());

        $meal->delete();

        return redirect()
            ->route('meals.index')
            ->with('status', __('messages.meals.deleted'));
    }

    /**
     * @return array{name: string, servings: int, prep_day: string, products: list<array{product_id: string, name: string, amount: float, unit: string}>}
     */
    private function mealAttributes(SaveMealRequest $request): array
    {
        $validated = $request->validated();

        return [
            'name' => trim($validated['name']),
            'servings' => (int) $validated['servings'],
            'prep_day' => $validated['prep_day'],
            'products' => collect($validated['ingredients'])
                ->map(fn (array $ingredient): array => [
                    'product_id' => $ingredient['product_id'],
                    'name' => '',
                    'amount' => (float) $ingredient['quantity'],
                    'unit' => $ingredient['unit'],
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  list<array{product_id: string, name: string, amount: float, unit: string}>  $products
     * @return list<array{product_id: string, name: string, amount: float, unit: string, nutrients: array<string, array{value: float|null, unit: string, estimated: bool}>}>
     */
    private function ownedMealProducts(SaveMealRequest $request, array $products): array
    {
        $ownedProducts = $request->user()
            ->products()
            ->whereIn('_id', array_column($products, 'product_id'))
            ->get()
            ->keyBy(fn (Product $product): string => (string) $product->getKey());

        foreach ($products as $index => $product) {
            $catalogProduct = $ownedProducts->get($product['product_id']);

            if (! $catalogProduct instanceof Product) {
                throw ValidationException::withMessages([
                    "ingredients.$index.product_id" => __('messages.validation.meal_product_invalid'),
                ]);
            }

            $products[$index]['name'] = $catalogProduct->name;
            $products[$index]['nutrients'] = $catalogProduct->nutrients ?? [];
        }

        return $products;
    }

    /**
     * @param  list<array{amount: float, nutrients?: array<string, array{value: float|null, unit: string, estimated: bool}>}>  $products
     * @return array<string, array{value: float|null, unit: string, estimated: bool}>
     */
    private function totalNutriments(array $products): array
    {
        $totals = [];

        foreach ($products as $product) {
            foreach ($product['nutrients'] ?? [] as $name => $nutrient) {
                $totals[$name] ??= [
                    'value' => null,
                    'unit' => $nutrient['unit'],
                    'estimated' => false,
                ];

                $totals[$name]['estimated'] = $totals[$name]['estimated'] || $nutrient['estimated'];

                if ($nutrient['value'] !== null) {
                    $totals[$name]['value'] = ($totals[$name]['value'] ?? 0) + ($nutrient['value'] * $product['amount'] / 100);
                }
            }
        }

        return $totals;
    }

    /**
     * @param  list<array<string, mixed>>  $products
     * @return list<array<string, mixed>>
     */
    private function mealProductSnapshots(array $products): array
    {
        foreach ($products as &$product) {
            unset($product['nutrients']);
        }

        return $products;
    }
}

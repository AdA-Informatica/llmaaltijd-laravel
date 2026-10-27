<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PrepDay;
use App\Http\Requests\SaveMealRequest;
use App\Models\Meal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class MealController
{
    public function index(Request $request): View
    {
        return view('meals.index', [
            'meals' => $request->user()
                ->meals()
                ->latest('updated_at')
                ->get()
        ]);
    }

    public function create(): View
    {
        return view('meals.create', [
            'meal' => new Meal([
                'name' => '',
                'servings' => null,
                'prep_day' => null,
                'ingredients' => [
                    ['label' => '', 'quantity' => null, 'unit' => null],
                ],
            ]),
            'prepDays' => PrepDay::options(),
        ]);
    }

    public function store(SaveMealRequest $request): RedirectResponse
    {
        $request->user()
            ->meals()
            ->create($this->mealAttributes($request));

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
        ]);
    }

    public function update(SaveMealRequest $request, Meal $meal): RedirectResponse
    {
        $meal = $request->user()
            ->meals()
            ->findOrFail($meal->getKey());

        $meal->update($this->mealAttributes($request));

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
     * @return array{name: string, servings: int, prep_day: string, ingredients: list<array{label: string, quantity: float, unit: string}>}
     */
    private function mealAttributes(SaveMealRequest $request): array
    {
        $validated = $request->validated();

        return [
            'name' => trim($validated['name']),
            'servings' => (int) $validated['servings'],
            'prep_day' => $validated['prep_day'],
            'ingredients' => collect($validated['ingredients'])
                ->map(fn (array $ingredient): array => [
                    'label' => trim($ingredient['label']),
                    'quantity' => (float) $ingredient['quantity'],
                    'unit' => $ingredient['unit'],
                ])
                ->values()
                ->all(),
        ];
    }
}

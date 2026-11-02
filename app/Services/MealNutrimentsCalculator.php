<?php

declare(strict_types=1);

namespace App\Services;

final class MealNutrimentsCalculator
{
    /**
     * @param  array<string, array{value: int|float|null, unit: string, estimated: bool}>  $nutrients
     * @return array<string, array{value: float|null, unit: string, estimated: bool}>
     */
    public function forAmount(array $nutrients, ?float $amount): array
    {
        $scaledNutrients = [];

        foreach ($nutrients as $name => $nutrient) {
            $value = $nutrient['value'];

            $scaledNutrients[$name] = [
                'value' => $value === null || $amount === null ? null : (float) $value * $amount / 100,
                'unit' => $nutrient['unit'],
                'estimated' => $nutrient['estimated'],
            ];
        }

        return $scaledNutrients;
    }

    /**
     * @param  list<array{amount: float, nutrients: array<string, array{value: int|float|null, unit: string, estimated: bool}>}>  $ingredients
     * @return array<string, array{value: float|null, unit: string, estimated: bool}>
     */
    public function total(array $ingredients): array
    {
        $totals = [];

        foreach ($ingredients as $ingredient) {
            foreach ($this->forAmount($ingredient['nutrients'], $ingredient['amount']) as $name => $nutrient) {
                $totals[$name] ??= [
                    'value' => null,
                    'unit' => $nutrient['unit'],
                    'estimated' => false,
                ];

                $totals[$name]['estimated'] = $totals[$name]['estimated'] || $nutrient['estimated'];

                if ($nutrient['value'] !== null) {
                    $totals[$name]['value'] = ($totals[$name]['value'] ?? 0) + $nutrient['value'];
                }
            }
        }

        return $totals;
    }
}

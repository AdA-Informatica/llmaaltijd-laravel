<?php

declare(strict_types=1);

namespace App\Enums;

enum Nutriments: string
{
    case Energy = 'energy';
    case Protein = 'protein';
    case Carbohydrates = 'carbohydrates';
    case Fat = 'fat';
    case Sugars = 'sugars';
    case Salt = 'salt';

    public function label(): string
    {
        return __("ui.meals.nutriments.$this->value");
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $nutriment) {
            $options[$nutriment->value] = $nutriment->label();
        }

        return $options;
    }
}

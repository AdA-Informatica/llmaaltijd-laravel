<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * NOVA food classification: how strongly a product has been processed,
 * from 1 (unprocessed) to 4 (ultra-processed).
 */
enum NovaGroup: int
{
    case Unprocessed = 1;
    case ProcessedIngredient = 2;
    case Processed = 3;
    case UltraProcessed = 4;

    public function label(): string
    {
        return __("ui.nova.groups.{$this->value}.label");
    }

    public function description(): string
    {
        return __("ui.nova.groups.{$this->value}.description");
    }
}

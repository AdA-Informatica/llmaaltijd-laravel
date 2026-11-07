<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Implicit feedback on products, collected during normal use for the
 * recommender (user-product matrix).
 */
enum ProductInteractionType: string
{
    /** The user opened a product's page. */
    case ProductViewed = 'product_viewed';

    /** The user scanned a product's barcode. */
    case ProductScanned = 'product_scanned';

    /** The user added a product to their products. */
    case ProductSaved = 'product_saved';

    /** A product is part of a meal in the user's week menu. */
    case MealPlanned = 'meal_planned';

    /** A smarter alternative was shown next to a product. */
    case AlternativeShown = 'alternative_shown';

    /** The user opened the details of a smarter alternative. */
    case AlternativeOpened = 'alternative_opened';

    /** The user added a smarter alternative to their products. */
    case AlternativeSaved = 'alternative_saved';
}

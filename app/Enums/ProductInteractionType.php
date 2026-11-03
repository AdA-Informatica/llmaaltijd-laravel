<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Implicit feedback on products, collected during normal use for the
 * recommender (user-product matrix).
 */
enum ProductInteractionType: string
{
    /** A smarter alternative was shown next to a product. */
    case AlternativeShown = 'alternative_shown';

    /** The user opened the details of a smarter alternative. */
    case AlternativeOpened = 'alternative_opened';

    /** The user added a smarter alternative to their products. */
    case AlternativeSaved = 'alternative_saved';
}

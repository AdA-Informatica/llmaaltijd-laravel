<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProductInteractionType;
use App\Models\Product;
use App\Models\User;

/**
 * Persists a shared catalog product and connects it to the requesting user.
 */
final class ProductCatalogService
{
    /**
     * @param  array{barcode: string, name: string|null, categories: list<string>, ingredients_text: string|null, nova_groups: int|null, nova_estimated: bool, nutrients: array<string, mixed>, prep_score?: array<string, mixed>}  $product
     */
    public function saveForUser(User $user, array $product): Product
    {
        $catalogProduct = Product::query()->updateOrCreate(
            ['barcode' => $product['barcode']],
            [
                'name' => $product['name'] ?? $product['barcode'],
                'categories' => $product['categories'],
                'ingredients_text' => $product['ingredients_text'],
                'nova_groups' => $product['nova_groups'],
                'nova_estimated' => $product['nova_estimated'],
                'nutrients' => $product['nutrients'],
                'prep_score' => $product['prep_score'] ?? null,
            ],
        );

        // Existing MongoDB documents may predate the many-to-many relation.
        // Initialize both sides before the relation tries to read these fields.
        if (! isset($user->getAttributes()['product_ids'])) {
            $user->setAttribute('product_ids', []);
            $user->save();
        }

        if (! isset($catalogProduct->getAttributes()['user_ids'])) {
            $catalogProduct->setAttribute('user_ids', []);
            $catalogProduct->save();
        }

        $user->products()->syncWithoutDetaching([$catalogProduct->getKey()]);
        $user->recordInteraction(ProductInteractionType::ProductSaved, $catalogProduct->barcode);

        return $catalogProduct;
    }
}

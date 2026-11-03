<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\ProductInteractionType;
use App\Models\User;
use App\Services\ProductCatalogService;
use App\Services\PythonService;
use App\Services\PythonServiceException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Shows one product with its nutrition values and how its Prep-score is built up.
 *
 * @phpstan-import-type ScoredProduct from PythonService
 */
final class ProductDetail extends Component
{
    #[Locked]
    public string $barcode;

    /** Where the back control leads: the product search, or the scanner the product came from. */
    #[Locked]
    public string $backUrl = '';

    #[Locked]
    public string $backLabel = '';

    /** @var ScoredProduct|null */
    public ?array $product = null;

    public ?string $error = null;

    public bool $saved = false;

    public function mount(PythonService $pythonService, string $barcode): void
    {
        $this->barcode = $barcode;
        $user = auth()->user();
        $this->saved = $user instanceof User && $user->products()->where('barcode', $barcode)->exists();

        try {
            $this->product = $pythonService->findProductWithPrepScore($barcode);
        } catch (PythonServiceException $exception) {
            report($exception);
            $this->error = __('ui.products.errors.unavailable');

            return;
        }

        if ($this->product === null) {
            $this->error = __('ui.products.errors.not_found');

            return;
        }

        if ($user instanceof User) {
            $user->recordInteraction(ProductInteractionType::ProductViewed, $barcode);
        }
    }

    public function saveToCatalog(PythonService $pythonService, ProductCatalogService $catalog): void
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        try {
            $product = $pythonService->findProductWithPrepScore($this->barcode);
        } catch (PythonServiceException $exception) {
            report($exception);
            $this->error = __('ui.products.errors.unavailable');

            return;
        }

        if ($product === null) {
            $this->error = __('ui.products.errors.not_found');

            return;
        }

        $catalog->saveForUser($user, $product);

        $this->saved = true;
    }

    /**
     * Removes the product from the user's own products; the shared catalog entry stays.
     */
    public function removeFromCatalog(): void
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        $catalogProduct = $user->products()->where('barcode', $this->barcode)->first();

        if ($catalogProduct !== null) {
            $user->products()->detach($catalogProduct->getKey());
        }

        $this->saved = false;
    }

    /**
     * @param  array{backUrl?: string, backLabel?: string}  $params  Parameters passed to the lazy component.
     */
    public function placeholder(array $params = []): View
    {
        return view('livewire.product-detail-placeholder', [
            'backUrl' => $params['backUrl'] ?? '',
            'backLabel' => $params['backLabel'] ?? '',
        ]);
    }

    public function render(): View
    {
        return view('livewire.product-detail');
    }
}

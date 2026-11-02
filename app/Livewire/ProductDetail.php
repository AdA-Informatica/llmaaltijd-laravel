<?php

declare(strict_types=1);

namespace App\Livewire;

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

    public function placeholder(): View
    {
        return view('livewire.product-detail-placeholder');
    }

    public function render(): View
    {
        return view('livewire.product-detail');
    }
}

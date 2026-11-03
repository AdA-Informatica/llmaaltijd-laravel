<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Forms\ProductSearchForm;
use App\Models\User;
use App\Services\ProductCatalogService;
use App\Services\PythonService;
use App\Services\PythonServiceException;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Searches products through the Python service and shows them sorted by
 * Prep-score.
 *
 * @phpstan-import-type ScoredProduct from PythonService
 */
final class ProductSearch extends Component
{
    public ProductSearchForm $form;

    /** @var list<ScoredProduct>|null Null until the first search. */
    public ?array $products = null;

    public ?string $error = null;

    /** @var list<string> */
    public array $savedBarcodes = [];

    public function mount(): void
    {
        $user = auth()->user();

        $this->savedBarcodes = $user instanceof User
            ? $user->products()->pluck('barcode')->map(fn (mixed $barcode): string => (string) $barcode)->all()
            : [];
    }

    public function search(PythonService $pythonService): void
    {
        $this->reset(['products', 'error']);

        $validated = $this->form->validate();

        try {
            $this->products = $pythonService->searchProducts($validated['searchTerm']);
        } catch (PythonServiceException $exception) {
            report($exception);
            $this->error = __('ui.products.errors.unavailable');
        }
    }

    public function addToCatalog(string $barcode, PythonService $pythonService, ProductCatalogService $catalog): void
    {
        $user = $this->user();

        try {
            $product = $pythonService->findProductWithPrepScore($barcode);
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
        $this->savedBarcodes = array_values(array_unique([...$this->savedBarcodes, $product['barcode']]));
    }

    public function render(): View
    {
        $user = auth()->user();

        return view('livewire.product-search', [
            'savedProducts' => $this->products === null && $user instanceof User ? $user->products()->orderBy('name')->get() : collect(),
        ]);
    }

    private function user(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}

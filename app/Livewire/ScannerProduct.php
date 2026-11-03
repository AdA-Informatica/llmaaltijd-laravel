<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Forms\ScannerProductForm;
use App\Models\User;
use App\Services\ProductCatalogService;
use App\Services\PythonService;
use App\Services\PythonServiceException;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Shows the nutrition values of a scanned product. The barcode arrives from
 * the scanner through an Alpine listener in the component view.
 *
 * @phpstan-import-type ScannedProduct from PythonService
 */
final class ScannerProduct extends Component
{
    public ScannerProductForm $form;

    /** @var ScannedProduct|null */
    public ?array $product = null;

    public ?string $error = null;

    public bool $saved = false;

    /**
     * Validates the scanned barcode and loads the product from Python.
     *
     * @param  PythonService  $pythonService  Resolved from the container.
     * @param  string  $barcode  Raw value emitted by the barcode scanner.
     */
    public function lookupProduct(PythonService $pythonService, string $barcode): void
    {
        $this->reset(['product', 'error', 'saved']);
        $this->form->barcode = $barcode;

        $validated = $this->form->validate();

        try {
            $this->product = $pythonService->findProductByBarcode($validated['barcode']);
        } catch (PythonServiceException $exception) {
            report($exception);
            $this->error = __('ui.scanner.errors.unavailable');

            return;
        }

        if ($this->product === null) {
            $this->error = __('ui.scanner.errors.not_found');
        }
    }

    /**
     * Clears the result so a new barcode can be scanned.
     */
    public function saveToCatalog(PythonService $pythonService, ProductCatalogService $catalog): void
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        if ($this->product === null) {
            return;
        }

        try {
            $product = $pythonService->findProductByBarcode($this->product['barcode']);
        } catch (PythonServiceException $exception) {
            report($exception);
            $this->error = __('ui.scanner.errors.unavailable');

            return;
        }

        if ($product === null) {
            $this->error = __('ui.scanner.errors.not_found');

            return;
        }

        $catalog->saveForUser($user, $product);

        $this->saved = true;
    }

    public function resetProduct(): void
    {
        $this->reset(['product', 'error', 'saved']);
        $this->form->reset();
        $this->resetValidation();
    }

    public function render(): View
    {
        return view('livewire.scanner-product');
    }
}

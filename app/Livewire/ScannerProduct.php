<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\ProductInteractionType;
use App\Livewire\Forms\ScannerProductForm;
use App\Models\User;
use App\Services\ProductCatalogService;
use App\Services\PythonService;
use App\Services\PythonServiceException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Shows the nutrition values of a scanned product. The barcode arrives from
 * the scanner through an Alpine listener in the component view and is kept in
 * the URL, so returning to the scanner (for example from the product details)
 * shows the same product again.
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

    #[Url(as: 'barcode', except: '')]
    public string $scannedBarcode = '';

    /**
     * Shows the product of a barcode carried in the URL.
     *
     * @param  PythonService  $pythonService  Resolved from the container.
     */
    public function mount(PythonService $pythonService): void
    {
        if ($this->scannedBarcode !== '') {
            $this->lookupProduct($pythonService, $this->scannedBarcode);
        }
    }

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
        $this->scannedBarcode = $barcode;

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

            return;
        }

        $user = auth()->user();

        if ($user instanceof User) {
            $user->recordInteraction(ProductInteractionType::ProductScanned, $this->product['barcode']);
        }
    }

    /**
     * Adds the scanned product to the user's own product list.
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

    /**
     * Clears the result so a new barcode can be scanned.
     */
    public function resetProduct(): void
    {
        $this->reset(['product', 'error', 'saved', 'scannedBarcode']);
        $this->form->reset();
        $this->resetValidation();
    }

    public function render(): View
    {
        return view('livewire.scanner-product');
    }
}

<?php

declare(strict_types=1);

namespace App\Livewire;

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

    public function mount(PythonService $pythonService, string $barcode): void
    {
        $this->barcode = $barcode;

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

    public function placeholder(): View
    {
        return view('livewire.product-detail-placeholder');
    }

    public function render(): View
    {
        return view('livewire.product-detail');
    }
}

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
 * Shows smarter alternatives for a product: comparable products from the same
 * category with a clearly better Prep-score, each with the factors that make
 * the difference. Showing, opening and saving an alternative are recorded as
 * implicit feedback for the recommender.
 *
 * @phpstan-import-type Alternative from PythonService
 */
final class ProductAlternatives extends Component
{
    #[Locked]
    public string $barcode;

    /** How many alternatives are shown; the scanner shows only the best one. */
    #[Locked]
    public int $limit = 3;

    /** @var list<Alternative> */
    public array $alternatives = [];

    /** Why there are no alternatives: no_score, no_category or none_found. */
    public string $status = '';

    public ?string $error = null;

    /** @var list<string> */
    public array $savedBarcodes = [];

    public function mount(PythonService $pythonService): void
    {
        try {
            $result = $pythonService->findAlternatives($this->barcode);
        } catch (PythonServiceException $exception) {
            report($exception);
            $this->error = __('ui.alternatives.unavailable');

            return;
        }

        $this->status = $result['status'] ?? '';
        $this->alternatives = array_slice($result['alternatives'] ?? [], 0, $this->limit);

        $user = $this->user();

        if ($user === null || $this->alternatives === []) {
            return;
        }

        $barcodes = array_map(fn (array $alternative): string => $alternative['product']['barcode'], $this->alternatives);
        $this->savedBarcodes = $user->products()->whereIn('barcode', $barcodes)->pluck('barcode')
            ->map(fn (mixed $barcode): string => (string) $barcode)->all();

        foreach ($barcodes as $barcode) {
            $this->record($user, ProductInteractionType::AlternativeShown, $barcode);
        }
    }

    /**
     * Records that the alternative was opened and shows its details.
     */
    public function openAlternative(string $barcode): void
    {
        if (! $this->isShown($barcode)) {
            return;
        }

        $user = $this->user();

        if ($user !== null) {
            $this->record($user, ProductInteractionType::AlternativeOpened, $barcode);
        }

        $this->redirectRoute('products.show', ['product' => $barcode]);
    }

    /**
     * Adds the alternative to the user's products.
     */
    public function saveAlternative(string $barcode, PythonService $pythonService, ProductCatalogService $catalog): void
    {
        $user = $this->user();

        abort_unless($user instanceof User, 403);

        if (! $this->isShown($barcode) || in_array($barcode, $this->savedBarcodes, true)) {
            return;
        }

        try {
            $product = $pythonService->findProductWithPrepScore($barcode);
        } catch (PythonServiceException $exception) {
            report($exception);
            $this->error = __('ui.alternatives.unavailable');

            return;
        }

        if ($product === null) {
            return;
        }

        $catalog->saveForUser($user, $product);
        $this->savedBarcodes[] = $barcode;
        $this->record($user, ProductInteractionType::AlternativeSaved, $barcode);
    }

    public function placeholder(): View
    {
        return view('livewire.product-alternatives-placeholder');
    }

    public function render(): View
    {
        return view('livewire.product-alternatives');
    }

    /**
     * Only alternatives this component showed can be opened or saved.
     */
    private function isShown(string $barcode): bool
    {
        return in_array($barcode, array_map(fn (array $alternative): string => $alternative['product']['barcode'], $this->alternatives), true);
    }

    private function record(User $user, ProductInteractionType $type, string $barcode): void
    {
        $user->productInteractions()->create([
            'type' => $type,
            'barcode' => $barcode,
            'source_barcode' => $this->barcode,
        ]);
    }

    private function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}

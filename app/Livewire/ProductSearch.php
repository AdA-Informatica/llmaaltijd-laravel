<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Forms\ProductSearchForm;
use App\Models\User;
use App\Services\ProductCatalogService;
use App\Services\PythonService;
use App\Services\PythonServiceException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Searches products through the Python service and shows them sorted by
 * Prep-score.
 *
 * The search term is kept in the URL (`?q=`) and the last results in the
 * session, so going back from a product shows the same results again
 * without searching Python a second time.
 *
 * @phpstan-import-type ScoredProduct from PythonService
 */
final class ProductSearch extends Component
{
    private const string LAST_SEARCH_SESSION_KEY = 'products.last_search';

    public ProductSearchForm $form;

    #[Url(as: 'q', except: '')]
    public string $query = '';

    #[Url(as: 'category', except: '')]
    public string $category = '';

    /** @var list<ScoredProduct>|null Null until the first search. */
    public ?array $products = null;

    public ?string $error = null;

    /** @var list<string> */
    public array $savedBarcodes = [];

    /**
     * Loads the saved barcodes and restores the search from the URL, from the
     * session when possible.
     */
    public function mount(PythonService $pythonService): void
    {
        $user = auth()->user();

        $this->savedBarcodes = $user instanceof User
            ? $user->products()->pluck('barcode')->map(fn (mixed $barcode): string => (string) $barcode)->all()
            : [];

        if ($this->query === '') {
            return;
        }

        $this->form->searchTerm = $this->query;

        $lastSearch = session(self::LAST_SEARCH_SESSION_KEY);

        if (
            is_array($lastSearch)
            && ($lastSearch['term'] ?? null) === $this->query
            && ($lastSearch['category'] ?? '') === $this->category
        ) {
            $this->products = $lastSearch['products'];

            return;
        }

        try {
            if ($this->category === '') {
                $this->search($pythonService);
            } else {
                $this->searchCategory($this->category, $pythonService);
            }
        } catch (ValidationException) {
            // An invalid term in the URL is not searched; the empty search page is shown.
        }
    }

    public function search(PythonService $pythonService): void
    {
        $this->reset(['products', 'error']);

        $validated = $this->form->validate();
        $this->query = $validated['searchTerm'];

        $this->category = '';
        $this->searchPython($pythonService, $validated['searchTerm']);
    }

    public function searchCategory(string $category, PythonService $pythonService): void
    {
        $validated = $this->form->validate();
        $this->category = $this->normalizeCategory($category);
        $this->searchPython($pythonService, $validated['searchTerm']);
    }

    private function searchPython(PythonService $pythonService, string $searchTerm): void
    {
        $this->reset(['products', 'error']);

        try {
            $this->products = $pythonService->searchProducts($searchTerm, $this->category);
        } catch (PythonServiceException $exception) {
            report($exception);
            $this->error = __('ui.products.errors.unavailable');

            return;
        }

        session()->put(self::LAST_SEARCH_SESSION_KEY, [
            'term' => $searchTerm,
            'category' => $this->category,
            'products' => $this->products,
        ]);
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
            'categoryPills' => $this->categoryPills(),
        ]);
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private function categoryPills(): array
    {
        if ($this->products === null) {
            return [];
        }

        $query = $this->normalizeCategory($this->query);
        $categories = [];

        foreach ($this->products as $product) {
            foreach ($product['categories'] as $category) {
                $value = $this->normalizeCategory($category);

                if ($value === '' || isset($categories[$value])) {
                    continue;
                }

                $categories[$value] = [
                    'label' => $product['category_names'][$category] ?? $this->categoryLabel($category),
                    'value' => $value,
                    'relevance' => $this->categoryRelevance($value, $query),
                ];
            }
        }

        uasort($categories, static fn (array $first, array $second): int => $second['relevance'] <=> $first['relevance']
            ?: strcasecmp($first['label'], $second['label'])
        );

        return array_values(array_map(
            static fn (array $category): array => [
                'label' => $category['label'],
                'value' => $category['value'],
            ],
            $categories,
        ));
    }

    /**
     * Fallback label for a category without a Dutch name in Open Food Facts.
     */
    private function categoryLabel(string $category): string
    {
        $label = str_contains($category, ':') ? substr($category, strrpos($category, ':') + 1) : $category;
        $label = str_replace(['-', '_'], ' ', $label);

        return ucfirst($label);
    }

    private function categoryRelevance(string $category, string $query): float
    {
        if ($query === '') {
            return 0;
        }

        if ($category === $query) {
            return 3;
        }

        if (str_starts_with($category, $query)) {
            return 2;
        }

        if (str_contains($category, $query)) {
            return 1;
        }

        similar_text($category, $query, $similarity);

        return $similarity / 100;
    }

    /**
     * The Open Food Facts category tag without its language prefix, such as
     * "plain-yogurts". Hyphens stay, because they are part of the tag.
     */
    private function normalizeCategory(string $value): string
    {
        $value = str_contains($value, ':') ? substr($value, strrpos($value, ':') + 1) : $value;
        $value = strtolower(trim($value));

        return trim((string) preg_replace('/[^a-z0-9]+/', '-', $value), '-');
    }

    private function user(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}

<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\ProductInteraction;
use App\Models\User;
use App\Services\PythonService;
use App\Services\PythonServiceException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

/**
 * Recommends healthy products on the dashboard. Every user's recorded
 * interactions go to the Python recommender, which personalizes when there is
 * enough history and falls back to popular products or meal-prep staples
 * (cold start) when there is not.
 *
 * @phpstan-import-type ScoredProduct from PythonService
 */
final class ProductRecommendations extends Component
{
    private const int LIMIT = 4;

    /** Interactions sent to the recommender, newest first. */
    private const int MAX_INTERACTIONS = 5000;

    private const int CACHE_SECONDS = 600;

    /** @var list<ScoredProduct&array{strategy: string}> */
    public array $recommendations = [];

    public ?string $error = null;

    public function mount(PythonService $pythonService): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return;
        }

        try {
            $this->recommendations = Cache::remember(
                "recommendations.{$user->getKey()}",
                self::CACHE_SECONDS,
                fn (): array => $pythonService->recommendProducts((string) $user->getKey(), $this->interactions(), self::LIMIT),
            );
        } catch (PythonServiceException $exception) {
            report($exception);
            $this->error = __('ui.recommendations.unavailable');
        }
    }

    public function placeholder(): View
    {
        return view('livewire.product-recommendations-placeholder');
    }

    public function render(): View
    {
        return view('livewire.product-recommendations');
    }

    /**
     * @return list<array{user_id: string, barcode: string, kind: string}>
     */
    private function interactions(): array
    {
        return ProductInteraction::query()
            ->whereNotNull('user_id')
            ->latest()
            ->limit(self::MAX_INTERACTIONS)
            ->get(['user_id', 'barcode', 'type'])
            ->map(fn (ProductInteraction $interaction): array => [
                'user_id' => (string) $interaction->user_id,
                'barcode' => $interaction->barcode,
                'kind' => $interaction->type->value,
            ])
            ->values()
            ->all();
    }
}

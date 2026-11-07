<x-card :title="trans_choice('ui.alternatives.title', max(count($alternatives), 1))" :description="__('ui.alternatives.description')" data-product-alternatives>
    @if ($error !== null)
        <p class="text-slate-600">{{ $error }}</p>
    @elseif ($alternatives === [])
        <p class="text-slate-600">{{ __('ui.alternatives.status.'.($status !== '' ? $status : 'none_found')) }}</p>
    @else
        <ul class="flex flex-col gap-3">
            @foreach ($alternatives as $alternative)
                @php($alternativeProduct = $alternative['product'])
                @php($alternativeBarcode = $alternativeProduct['barcode'])
                <li wire:key="alternative-{{ $alternativeBarcode }}" class="rounded-xl bg-slate-50 p-3 sm:p-4">
                    <div class="flex items-start gap-3">
                        <x-prep-score-badge :total="$alternativeProduct['prep_score']['total']" />
                        <div class="min-w-0 flex-1">
                            <a
                                href="{{ route('products.show', ['product' => $alternativeBarcode]) }}"
                                wire:click.prevent="openAlternative('{{ $alternativeBarcode }}')"
                                class="line-clamp-2 font-semibold text-slate-900 wrap-anywhere hover:text-primary-700 hover:underline"
                            >{{ $alternativeProduct['name'] ?? __('ui.scanner.unnamed_product') }}</a>
                            <p class="text-sm text-slate-600">{{ collect([$alternativeProduct['brand'], __('ui.alternatives.compared_within', ['category' => $alternative['category_name'] ?? $alternative['category']])])->filter()->join(' · ') }}</p>
                        </div>
                        <span class="shrink-0 rounded-lg bg-primary-100 px-2 py-1 text-sm font-bold tabular-nums text-primary-800">{{ __('ui.alternatives.score_difference', ['points' => $alternative['score_difference']]) }}</span>
                    </div>

                    @if ($alternative['reasons'] !== [])
                        <ul class="mt-3 flex flex-col gap-1.5" aria-label="{{ __('ui.alternatives.reasons') }}">
                            @foreach ($alternative['reasons'] as $reason)
                                <li class="flex items-baseline justify-between gap-3 text-sm">
                                    <span class="min-w-0 text-slate-700">
                                        <span class="font-medium text-slate-900">{{ __("ui.prep_score.factors.{$reason['key']}") }}</span>
                                        {{ __("ui.prep_score.factor_values.{$reason['key']}", ['value' => __('ui.alternatives.value_change', [
                                            'from' => str_replace('.', ',', (string) round($reason['original_value'] ?? 0, 1)),
                                            'to' => str_replace('.', ',', (string) round($reason['alternative_value'] ?? 0, 1)),
                                        ])]) }}
                                        @if ($reason['estimated'])
                                            <x-estimated-badge class="ml-1" />
                                        @endif
                                        @if ($reason['note'] !== null)
                                            <span class="block text-primary-700">{{ __("ui.prep_score.notes.{$reason['note']}") }}</span>
                                        @endif
                                    </span>
                                    <span class="shrink-0 font-semibold tabular-nums text-primary-700">{{ __('ui.prep_score.points', ['points' => '+'.$reason['points_difference']]) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <x-button variant="secondary" icon="arrow-top-right-on-square" :href="route('products.show', ['product' => $alternativeBarcode])" wire:click.prevent="openAlternative('{{ $alternativeBarcode }}')">{{ __('ui.alternatives.view') }}</x-button>
                        @if (in_array($alternativeBarcode, $savedBarcodes, true))
                            <x-button variant="secondary" icon="check-circle" disabled>{{ __('ui.products.saved') }}</x-button>
                        @else
                            <x-button icon="plus" wire:click="saveAlternative('{{ $alternativeBarcode }}')" wire:loading.attr="disabled" wire:target="saveAlternative('{{ $alternativeBarcode }}')">{{ __('ui.products.save') }}</x-button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    <details class="mt-4 text-sm text-slate-600">
        <summary class="cursor-pointer font-medium text-primary-700">{{ __('ui.alternatives.how_title') }}</summary>
        <p class="mt-2">{{ __('ui.alternatives.how', ['points' => config('prep_score.alternatives.min_score_improvement')]) }}</p>
    </details>
</x-card>

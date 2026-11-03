<x-card :title="__('ui.recommendations.title')" :description="__('ui.recommendations.description')" data-recommendations>
    @if ($error !== null)
        <p class="text-slate-600">{{ $error }}</p>
    @elseif ($recommendations === [])
        <p class="text-slate-600">{{ __('ui.recommendations.empty') }}</p>
    @else
        <ul class="-mx-3 -mb-2">
            @foreach ($recommendations as $recommendation)
                <li wire:key="recommendation-{{ $recommendation['barcode'] }}">
                    <a href="{{ route('products.show', $recommendation['barcode']) }}" class="flex min-h-14 items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-slate-50">
                        <x-prep-score-badge :total="$recommendation['prep_score']['total']" />
                        <span class="min-w-0 flex-1">
                            <span class="line-clamp-2 font-medium text-slate-900 wrap-anywhere">{{ $recommendation['name'] ?? __('ui.scanner.unnamed_product') }}</span>
                            <span class="block text-sm text-slate-600">{{ collect([$recommendation['brand'], __('ui.recommendations.strategies.'.$recommendation['strategy'])])->filter()->join(' · ') }}</span>
                        </span>
                        <x-bladewind::icon name="chevron-right" class="size-5 shrink-0 text-slate-400" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-card>

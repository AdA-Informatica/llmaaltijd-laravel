@props(['nutrients'])

<x-bladewind::card :has_shadow="false">
    <h2 class="text-xl font-bold">{{ __('ui.scanner.nutrition_title') }}</h2>
    <p class="mt-1 text-sm text-slate-500">{{ __('ui.scanner.per_100g') }}</p>

    @if (collect($nutrients)->contains('estimated', true))
        <p class="mt-3 text-sm text-orange-700">{{ __('ui.scanner.estimated_hint') }}</p>
    @endif

    <dl class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3">
        @foreach ($nutrients as $nutrientName => $nutrient)
            <div wire:key="nutrient-{{ $nutrientName }}">
                <dt class="text-sm text-slate-500">{{ __("ui.scanner.nutrients.{$nutrientName}") }}</dt>
                <dd @class(['mt-1 text-lg font-bold', 'text-slate-400' => $nutrient['value'] === null])>
                    @if ($nutrient['value'] === null)
                        {{ __('ui.common.unknown') }}
                    @else
                        {{ __('ui.scanner.amount', [
                            'value' => str_replace('.', ',', (string) round($nutrient['value'], 2)),
                            'unit' => __("ui.units.{$nutrient['unit']}"),
                        ]) }}
                    @endif
                </dd>
                @if ($nutrient['estimated'])
                    <dd class="mt-1">
                        <x-estimated-badge />
                    </dd>
                @endif
            </div>
        @endforeach
    </dl>
</x-bladewind::card>

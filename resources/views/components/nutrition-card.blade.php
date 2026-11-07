@props(['nutrients'])

<x-card :title="__('ui.scanner.nutrition_title')" :description="__('ui.scanner.per_100g')">
    @if (collect($nutrients)->contains('estimated', true))
        <p class="mb-4 flex items-start gap-2 rounded-xl bg-amber-50 px-3 py-2.5 text-sm text-amber-900">
            <x-bladewind::icon name="information-circle" class="mt-0.5 size-4 shrink-0" />
            {{ __('ui.scanner.estimated_hint') }}
        </p>
    @endif

    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        @foreach ($nutrients as $nutrientName => $nutrient)
            <div wire:key="nutrient-{{ $nutrientName }}" class="rounded-xl bg-slate-50 p-3">
                <dt class="text-sm text-slate-600">{{ __("ui.scanner.nutrients.{$nutrientName}") }}</dt>
                <dd @class(['mt-0.5 text-lg font-bold tabular-nums', 'text-slate-500' => $nutrient['value'] === null, 'text-slate-900' => $nutrient['value'] !== null])>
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
</x-card>

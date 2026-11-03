@props(['nova'])

@php
    $group = \App\Enums\NovaGroup::tryFrom((int) ($nova['group'] ?? 0));
@endphp

<x-bladewind::card :has_shadow="false">
    <h2 class="text-xl font-bold">{{ __('ui.nova.title') }}</h2>
    <p class="mt-1 text-sm text-slate-500">{{ __('ui.nova.intro') }}</p>

    <div class="mt-5 flex items-center gap-4">
        <span
            @class([
                'flex size-14 shrink-0 items-center justify-center rounded-xl text-2xl font-bold',
                'bg-emerald-100 text-emerald-800' => $group === \App\Enums\NovaGroup::Unprocessed,
                'bg-yellow-100 text-yellow-800' => $group === \App\Enums\NovaGroup::ProcessedIngredient,
                'bg-orange-100 text-orange-800' => $group === \App\Enums\NovaGroup::Processed,
                'bg-red-100 text-red-800' => $group === \App\Enums\NovaGroup::UltraProcessed,
                'bg-slate-100 text-slate-400' => $group === null,
            ])
            aria-hidden="true"
        >
            {{ $group?->value ?? '?' }}
        </span>

        <div>
            @if ($group === null)
                <p class="font-bold text-slate-400">{{ __('ui.common.unknown') }}</p>
                <p class="text-sm text-slate-500">{{ __('ui.nova.unknown') }}</p>
            @else
                <p class="font-bold">{{ __('ui.nova.group', ['group' => $group->value]) }} · {{ $group->label() }}</p>
                <p class="text-sm text-slate-500">{{ $group->description() }}</p>
            @endif
        </div>
    </div>

    @if ($group !== null && $nova['estimated'])
        <p class="mt-4 flex items-center gap-2 text-sm text-orange-700">
            <span class="inline-flex rounded-full bg-orange-100 px-2 py-0.5 text-xs font-semibold text-orange-700">
                {{ __('ui.scanner.estimated') }}
            </span>
            {{ __('ui.nova.estimated_hint') }}
        </p>
    @endif
</x-bladewind::card>

@props(['nova'])

@php
    $group = \App\Enums\NovaGroup::tryFrom((int) ($nova['group'] ?? 0));
@endphp

<x-card :title="__('ui.nova.title')" :description="__('ui.nova.intro')">
    <div class="flex items-center gap-4">
        <span
            @class([
                'flex size-14 shrink-0 items-center justify-center rounded-xl text-2xl font-bold',
                'bg-primary-100 text-primary-800' => $group === \App\Enums\NovaGroup::Unprocessed,
                'bg-yellow-100 text-yellow-900' => $group === \App\Enums\NovaGroup::ProcessedIngredient,
                'bg-orange-100 text-orange-900' => $group === \App\Enums\NovaGroup::Processed,
                'bg-red-100 text-red-800' => $group === \App\Enums\NovaGroup::UltraProcessed,
                'bg-slate-100 text-slate-600' => $group === null,
            ])
            aria-hidden="true"
        >
            {{ $group?->value ?? '?' }}
        </span>

        <div class="min-w-0">
            @if ($group === null)
                <p class="font-semibold text-slate-700">{{ __('ui.common.unknown') }}</p>
                <p class="text-sm text-slate-600">{{ __('ui.nova.unknown') }}</p>
            @else
                <p class="font-semibold text-slate-900">{{ __('ui.nova.group', ['group' => $group->value]) }} · {{ $group->label() }}</p>
                <p class="text-sm text-slate-600">{{ $group->description() }}</p>
            @endif
        </div>
    </div>

    @if ($group !== null && $nova['estimated'])
        <p class="mt-4 flex flex-wrap items-center gap-2 text-sm text-slate-700">
            <x-estimated-badge />
            {{ __('ui.nova.estimated_hint') }}
            @if (($nova['confidence'] ?? null) !== null)
                {{ __('ui.nova.confidence', ['percent' => (int) round($nova['confidence'] * 100)]) }}
            @endif
        </p>
        @if (($nova['reasons'] ?? []) !== [])
            <div class="mt-3" data-nova-reasons>
                <p class="text-sm font-medium text-slate-900">{{ __('ui.nova.reasons_title') }}</p>
                <ul class="mt-2 flex flex-wrap gap-2">
                    @foreach ($nova['reasons'] as $reason)
                        <li class="rounded-lg bg-slate-100 px-2.5 py-1 text-sm text-slate-700">{{ $reason }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endif
</x-card>

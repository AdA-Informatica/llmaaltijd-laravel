@props(['prepScore'])

<x-card :title="__('ui.prep_score.title')" :description="__('ui.prep_score.explanation')">
    <x-slot:actions>
        <x-prep-score-badge :total="$prepScore['total']" />
    </x-slot:actions>

    @if ($prepScore['total'] === null)
        <p class="text-sm text-slate-600">{{ __('ui.prep_score.insufficient_data') }}</p>
    @endif

    @if ($prepScore['based_on_estimates'])
        <p class="mt-3 flex items-start gap-2 rounded-xl bg-amber-50 px-3 py-2.5 text-sm text-amber-900">
            <x-bladewind::icon name="information-circle" class="mt-0.5 size-4 shrink-0" />
            {{ __('ui.prep_score.based_on_estimates') }}
        </p>
    @endif

    @if ($prepScore['factors'] !== [])
        <h3 class="mt-5 text-sm font-semibold text-slate-900">{{ __('ui.prep_score.factors_title') }}</h3>

        <dl class="mt-2 divide-y divide-slate-100">
            @foreach ($prepScore['factors'] as $factor)
                <div wire:key="factor-{{ $factor['key'] }}" class="flex items-center justify-between gap-4 py-3">
                    <dt class="min-w-0">
                        <span class="text-sm font-medium text-slate-900">{{ __("ui.prep_score.factors.{$factor['key']}") }}</span>
                        <span class="block text-sm text-slate-600">
                            {{ __("ui.prep_score.factor_values.{$factor['key']}", ['value' => str_replace('.', ',', (string) round($factor['value'] ?? 0, 2))]) }}
                        </span>
                        @if ($factor['note'] !== null)
                            <span class="block text-sm text-primary-700">{{ __("ui.prep_score.notes.{$factor['note']}") }}</span>
                        @endif
                    </dt>
                    <dd class="flex shrink-0 items-center gap-2">
                        @if ($factor['estimated'])
                            <x-estimated-badge />
                        @endif
                        <span @class([
                            'text-sm font-bold tabular-nums',
                            'text-red-700' => $factor['points'] < 0,
                            'text-primary-700' => $factor['points'] > 0,
                            'text-slate-500' => $factor['points'] === 0,
                        ])>
                            {{ __('ui.prep_score.points', ['points' => $factor['points'] > 0 ? '+'.$factor['points'] : $factor['points']]) }}
                        </span>
                    </dd>
                </div>
            @endforeach
        </dl>
    @endif

    @if ($prepScore['price_status'] !== null)
        <p class="mt-4 border-t border-slate-100 pt-4 text-sm text-slate-600">{{ __("ui.prep_score.price_status.{$prepScore['price_status']}") }}</p>
    @endif
</x-card>

@props(['prepScore'])

<x-bladewind::card :has_shadow="false">
    <div class="flex items-start justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold">{{ __('ui.prep_score.title') }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ __('ui.prep_score.explanation') }}</p>
        </div>

        <x-prep-score-badge :total="$prepScore['total']" />
    </div>

    @if ($prepScore['total'] === null)
        <p class="mt-4 text-sm text-slate-500">{{ __('ui.prep_score.insufficient_data') }}</p>
    @endif

    @if ($prepScore['based_on_estimates'])
        <p class="mt-4 text-sm text-orange-700">{{ __('ui.prep_score.based_on_estimates') }}</p>
    @endif

    @if ($prepScore['factors'] !== [])
        <h3 class="mt-6 text-sm font-semibold text-slate-900">{{ __('ui.prep_score.factors_title') }}</h3>

        <dl class="mt-3 divide-y divide-slate-200">
            @foreach ($prepScore['factors'] as $factor)
                <div wire:key="factor-{{ $factor['key'] }}" class="flex items-center justify-between gap-4 py-3">
                    <dt>
                        <span class="text-sm font-medium text-slate-900">{{ __("ui.prep_score.factors.{$factor['key']}") }}</span>
                        <span class="block text-xs text-slate-500">
                            {{ __("ui.prep_score.factor_values.{$factor['key']}", ['value' => str_replace('.', ',', (string) round($factor['value'] ?? 0, 2))]) }}
                        </span>
                        @if ($factor['note'] !== null)
                            <span class="block text-xs text-emerald-700">{{ __("ui.prep_score.notes.{$factor['note']}") }}</span>
                        @endif
                    </dt>
                    <dd class="flex items-center gap-2">
                        @if ($factor['estimated'])
                            <x-estimated-badge />
                        @endif
                        <span @class([
                            'text-sm font-bold',
                            'text-red-700' => $factor['points'] < 0,
                            'text-emerald-700' => $factor['points'] > 0,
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
        <p class="mt-6 border-t border-slate-200 pt-4 text-sm text-slate-500">{{ __("ui.prep_score.price_status.{$prepScore['price_status']}") }}</p>
    @endif
</x-bladewind::card>

@props(['nutriments' => []])

<div {{ $attributes }}>
    <h2 class="text-lg font-semibold text-slate-900">{{ __('ui.meals.nutriments_title') }}</h2>
    <p class="mt-0.5 text-sm text-slate-600">{{ __('ui.meals.nutriments_description') }}</p>

    <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
        @foreach (App\Enums\Nutriments::options() as $key => $label)
            @php($nutriment = $nutriments[$key] ?? null)
            <div class="rounded-xl bg-slate-50 p-3">
                <dt class="text-sm text-slate-600">{{ $label }}</dt>
                <dd class="mt-0.5 text-lg font-bold tabular-nums text-slate-900">
                    @if (is_array($nutriment) && is_numeric($nutriment['value'] ?? null))
                        {{ number_format((float) $nutriment['value'], 1, ',', '') }} {{ $nutriment['unit'] ?? ($key === 'energy' ? 'kcal' : 'g') }}
                    @else
                        –
                    @endif
                </dd>
                @if (is_array($nutriment) && ($nutriment['estimated'] ?? false))
                    <dd class="mt-1"><x-estimated-badge /></dd>
                @endif
            </div>
        @endforeach
    </dl>
</div>

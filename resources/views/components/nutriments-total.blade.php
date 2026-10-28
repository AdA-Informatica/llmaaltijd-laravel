@props(['nutriments' => [], 'interactive' => false])

<div class="mt-6 flex flex-col border-t border-slate-200 pt-5" @if ($interactive) data-total-nutriments @endif>
    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
        {{ __('ui.meals.nutriments_title') }}
    </p>

    <div class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-3">
        @foreach (App\Enums\Nutriments::options() as $key => $label)
            @php($nutriment = $nutriments[$key] ?? null)
            <div>
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-sm font-bold" @if ($interactive) data-total-nutriment-value="{{ $key }}" @endif>
                    @if (is_array($nutriment) && is_numeric($nutriment['value'] ?? null))
                        {{ number_format((float) $nutriment['value'], 2, ',', '') }} {{ $nutriment['unit'] ?? ($key === 'energy' ? 'kcal' : 'g') }}
                    @else
                        —
                    @endif
                </p>
                <span class="mt-1 text-xs text-amber-700 {{ is_array($nutriment) && ($nutriment['estimated'] ?? false) ? '' : 'hidden' }}" @if ($interactive) data-total-nutriment-estimated="{{ $key }}" @endif>
                    {{ __('ui.scanner.estimated') }}
                </span>
            </div>
        @endforeach
    </div>
</div>

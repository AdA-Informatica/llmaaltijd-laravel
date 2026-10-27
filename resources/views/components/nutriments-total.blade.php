<div class="mt-6 flex flex-wrap flex-col border-t border-slate-200 pt-5">
    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
        {{ __('ui.meals.nutriments_title') }}
    </p>

    <div class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-3">

        {{-- Define test nutriments --}}
        @foreach (App\Enums\Nutriments::options() as $value => $label)
            <div>
                <p class="text-sm text-slate-500">
                    {{ __("ui.meals.nutriments.$value") }}
                </p>

                <p class="mt-1 text-s font-bold">
                    {{ random_int(100, 1000) }}

                    @if($value === 'energy')
                        kcal
                    @else
                        g
                    @endif
                </p>
            </div>
        @endforeach
    </div>
</div>

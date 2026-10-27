@extends('layouts.app', ['title' => __('ui.meals.edit').' · '.config('app.name')])

@section('content')
    <main class="mx-auto max-w-3xl mt-7 px-4 py-6 sm:px-6 sm:py-8" xmlns:x-bladewind="http://www.w3.org/1999/html">
        <div class="flex align-middle items-center gap-4">
            <a href="{{ route('meals.index') }}" class="p-2 hover:bg-white rounded-2xl">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#314158" class="size-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                </svg>
            </a>

            <div class="flex flex-col">
                <h2 class="font-medium text-[1.3rem] text-[#5b956e]">{{ __('ui.meals.meal_planner') }}</h2>
                <h1 class="text-3xl font-bold tracking-tight">{{ __('ui.meals.edit') }}</h1>
            </div>
        </div>

        <section class="mt-8 w-full border border-slate-200 rounded-2xl p-8 bg-white">
            <form action="{{ route('meals.update', $meal) }}" method="post" class="space-y-5" data-meal-form>
                @csrf
                @method('PUT')

                @if ($errors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        <p class="font-semibold">{{ __('ui.meals.not_saving_meal') }}</p>

                        <ul class="mt-2 list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <label for="name" class="font-medium">{{ __('ui.meals.name') }}</label>
                <x-bladewind::input name="name" id="name" class="mt-2 rounded-2xl bg-[#fbfaf7]" placeholder="Bijv. Lasagna" value="{{ old('name', $meal->name) }}" required />

                <div class="flex gap-3">
                    <div class="flex flex-col w-full">
                        <label for="servings" class="font-medium">{{ __('ui.meals.total_servings') }}</label>
                        <x-bladewind::input name="servings" id="servings" class="mt-2 rounded-2xl bg-[#fbfaf7]" numeric="true" placeholder="2" value="{{ old('servings', $meal->servings) }}" required />
                    </div>

                    <div class="flex flex-col w-full">
                        <label for="prep_day" class="font-medium">{{ __('ui.meals.prepare_day') }}</label>

                        <select id="prep_day" name="prep_day" class="bw-raw-select h-11 mt-2 w-full rounded-2xl bg-[#fbfaf7]" required>
                            <option value="">{{ __('ui.meals.select_day') }}</option>

                            @foreach ($prepDays as $value => $label)
                                <option value="{{ $value }}"
                                    @selected(old('prep_day', $meal->prep_day->value) === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-end border-t border-slate-200 mt-4 justify-between">
                    <div class="flex flex-col mt-8">
                        <h3 class="font-medium text-[1.3rem]">{{ __('ui.meals.ingredient') }}</h3>
                        <p class="text-sm text-gray-500">{{ __('ui.meals.ingredient_description') }}</p>
                    </div>

                    <button type="button" data-add-ingredient class="flex gap-3 items-center hover:bg-[#eeeafd] p-2 rounded-2xl">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#4f39f6" class="size-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>

                        <span class="font-medium text-[#4f39f6] text-[1.1rem]">Toevoegen</span>
                    </button>
                </div>

                <div data-ingredient-list class="space-y-3 mt-2">
                    @foreach($meal->ingredients as $index => $ingredient)
                        <div data-ingredient-row class="flex gap-3 items-start">
                            <div class="flex-1 min-w-0">
                                <x-bladewind::input name="ingredient_label_{{ $index }}" id="ingredient_label_{{ $index }}" class="rounded-2xl bg-[#fbfaf7] w-full" placeholder="Ingrediënt" value="{{ old('ingredient_label_'.$index, $ingredient['label']) }}" required />
                            </div>

                            <div class="w-24 shrink-0">
                                <x-bladewind::input name="ingredient_quantity_{{ $index }}" id="ingredient_quantity_{{ $index }}" class="rounded-2xl bg-[#fbfaf7] w-full" numeric="true" placeholder="Hoeveel" value="{{ old('ingredient_quantity_'.$index, $ingredient['quantity']) }}" required />
                            </div>

                            <select name="ingredient_unit_{{ $index }}" id="ingredient_unit_{{ $index }}" class="bw-raw-select h-11 w-20 shrink-0 rounded-2xl bg-[#fbfaf7]">
                                <option value="g" @selected(old('ingredient_unit_'.$index, $ingredient['unit']) === 'g')>g</option>
                                <option value="ml" @selected(old('ingredient_unit_'.$index, $ingredient['unit']) === 'ml')>ml</option>
                            </select>

                            <button data-remove-ingredient type="button" class="mt-0 flex size-11 shrink-0 items-center justify-center rounded-2xl text-gray-300 hover:bg-[#fffbfa] hover:text-[#eecdc9]" aria-label="Ingrediënt verwijderen">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" class="size-6 stroke-current">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    @endforeach
                </div>

                <template data-ingredient-template>
                    <div data-ingredient-row class="flex gap-3 items-start">
                        <div class="flex-1 min-w-0">
                            <x-bladewind::input name="ingredient_label__INDEX__" id="ingredient_label__INDEX__" class="rounded-2xl bg-[#fbfaf7] w-full" placeholder="Ingrediënt" required />
                        </div>

                        <div class="w-24 shrink-0">
                            <x-bladewind::input name="ingredient_quantity__INDEX__" id="ingredient_quantity__INDEX__" class="rounded-2xl bg-[#fbfaf7]" numeric="true" placeholder="Hoeveel" required />
                        </div>

                        <select name="ingredient_unit__INDEX__" id="ingredient_unit__INDEX__" class="bw-raw-select h-11 w-20 shrink-0 rounded-2xl bg-[#fbfaf7]">
                            <option value="g">g</option>
                            <option value="ml">ml</option>
                        </select>

                        <button data-remove-ingredient type="button" class="mt-0 flex size-11 shrink-0 items-center justify-center rounded-2xl text-gray-300 hover:bg-[#fffbfa] hover:text-[#eecdc9]" aria-label="Ingrediënt verwijderen">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" class="size-6 stroke-current">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </template>

                <div class="flex gap-4 items-start justify-end mt-2">
                    <a href="{{ route('meals.index') }}" type="button" class="rounded-xl border border-slate-300 px-4 py-3 text-[0.8rem] font-medium text-slate-700 transition-colors hover:bg-slate-50">
                        {{ __('ui.meals.cancel') }}
                    </a>

                    <button type="submit" class="rounded-xl bg-[#4f39f6] px-4 py-3 font-medium text-[0.8rem] text-white transition-colors hover:bg-[#402bd8]">
                        {{ __('ui.meals.save') }}
                    </button>
                </div>
            </form>
        </section>
    </main>
@endsection

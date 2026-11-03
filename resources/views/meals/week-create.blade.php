@extends('layouts.app', ['title' => ($week->exists ? __('ui.week_planning.edit') : __('ui.week_planning.title')).' · '.config('app.name')])

@section('hide-tab-bar', true)

@section('content')
    @php
        $selectedEntries = collect(old('entries', $formEntries))->keyBy('day');
        $mealOptions = $meals->mapWithKeys(fn ($meal): array => [(string) $meal->getKey() => $meal->name])->all();
        $weekStart = \Carbon\CarbonImmutable::parse($week->week_start)->locale('nl');
        $weekEnd = $weekStart->addDays(6);
    @endphp
    <x-page :title="$week->exists ? __('ui.week_planning.edit') : __('ui.week_planning.title')" :back="route('meals.index')" :back-label="__('ui.week_planning.back_meals')" width="narrow">
        <form action="{{ $week->exists ? route('meals.weeks.update', $week) : route('meals.weeks.store') }}" method="POST" class="flex flex-col gap-4 sm:gap-6" novalidate>
            @csrf
            @if ($week->exists)
                @method('PUT')
            @endif
            <input type="hidden" name="week_start" value="{{ old('week_start', $week->week_start) }}">

            @if ($errors->any())
                <x-bladewind::alert type="error" :show_close_icon="false">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-bladewind::alert>
            @endif

            <x-card :title="__('ui.week_planning.week_and_prep_day')">
                <nav class="flex items-center gap-2 rounded-xl bg-slate-50 p-1" aria-label="{{ __('ui.week_planning.navigation') }}">
                    <a href="{{ route('meals.weeks.create', ['week_start' => $weekStart->subWeek()->toDateString()]) }}" class="flex size-11 shrink-0 items-center justify-center rounded-lg text-slate-600 hover:bg-white" aria-label="{{ __('ui.week_planning.previous_week') }}">
                        <x-bladewind::icon name="chevron-left" class="size-5" />
                    </a>
                    <p class="min-w-0 flex-1 text-center">
                        <span class="block font-semibold text-slate-900">{{ __('ui.week_planning.week_number', ['week' => $weekStart->isoWeek, 'year' => $weekStart->isoWeekYear]) }}</span>
                        <span class="block text-sm text-slate-600">{{ $weekStart->translatedFormat('j M') }} – {{ $weekEnd->translatedFormat('j M') }}</span>
                    </p>
                    <a href="{{ route('meals.weeks.create', ['week_start' => $weekStart->addWeek()->toDateString()]) }}" class="flex size-11 shrink-0 items-center justify-center rounded-lg text-slate-600 hover:bg-white" aria-label="{{ __('ui.week_planning.next_week') }}">
                        <x-bladewind::icon name="chevron-right" class="size-5" />
                    </a>
                </nav>

                <x-field class="mt-4" :label="__('ui.week_planning.prep_day')" for="prep_date" :hint="__('ui.week_planning.prep_day_hint')" error="prep_date">
                    <x-date-input id="prep_date" name="prep_date" :value="old('prep_date', $week->prep_date)" :invalid="$errors->has('prep_date')" />
                </x-field>
            </x-card>

            <x-card :title="__('ui.week_planning.choose_meals')" :description="__('ui.week_planning.schedule_description')">
                @if ($meals->isEmpty())
                    <div class="flex flex-col items-start gap-4">
                        <div>
                            <p class="font-medium text-slate-900">{{ __('ui.week_planning.first_meal') }}</p>
                            <p class="text-slate-600">{{ __('ui.week_planning.first_meal_description') }}</p>
                        </div>
                        <x-button :href="route('meals.create')" icon="plus" class="w-full sm:w-auto">{{ __('ui.week_planning.create_meal') }}</x-button>
                    </div>
                @else
                    <ol class="-mx-4 divide-y divide-slate-100 border-t border-slate-100 sm:-mx-6">
                        @foreach ($prepDays as $day => $label)
                            @php
                                $index = $loop->index;
                                $entry = $selectedEntries->get($index + 1, []);
                                $date = $weekStart->addDays($index);
                            @endphp
                            <li class="px-4 py-4 sm:px-6" x-data="{ portions: {{ (int) ($entry['servings'] ?? 1) }}, maxPortions: {{ \App\Models\WeekMenu::MAX_SERVINGS }} }">
                                <input type="hidden" name="entries[{{ $index }}][day]" value="{{ $index + 1 }}">
                                <h3 class="mb-2 flex items-baseline gap-2">
                                    <span class="font-semibold text-slate-900">{{ $label }}</span>
                                    <span class="text-sm text-slate-600">{{ $date->translatedFormat('j M') }}</span>
                                </h3>
                                <div class="grid grid-cols-[minmax(0,1fr)_auto] items-end gap-3">
                                    <div class="min-w-0">
                                        <label id="entries_{{ $index }}_meal-label" for="entries_{{ $index }}_meal" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('ui.week_planning.meal') }}<span class="sr-only"> {{ $label }}</span></label>
                                        <x-select-input
                                            :id="'entries_'.$index.'_meal'"
                                            :name="'entries['.$index.'][meal_id]'"
                                            :options="$mealOptions"
                                            :selected="$entry['meal_id'] ?? ''"
                                            :placeholder="__('ui.week_planning.no_meal')"
                                        />
                                    </div>
                                    <div>
                                    <span id="entries_{{ $index }}_portions" class="mb-1.5 block text-sm font-medium text-slate-700">{{ __('ui.week_planning.portions') }}</span>
                                    <div class="flex items-center rounded-xl border border-slate-300 bg-white" role="group" aria-labelledby="entries_{{ $index }}_portions">
                                        <button type="button" x-on:click="portions = Math.max(1, Number(portions) - 1)" x-bind:disabled="portions <= 1" class="flex size-11 items-center justify-center rounded-l-xl text-slate-700 hover:bg-slate-50 disabled:opacity-40" aria-label="{{ __('ui.week_planning.fewer_portions') }}">
                                            <x-bladewind::icon name="minus" class="size-4" />
                                        </button>
                                        <input name="entries[{{ $index }}][servings]" x-model.number="portions" value="{{ (int) ($entry['servings'] ?? 1) }}" type="text" inputmode="numeric" pattern="[0-9]*" aria-label="{{ __('ui.week_planning.portions') }} {{ $label }}"
                                            x-bind:style="{ width: `${Math.max(1, String(portions).length) * 1.2 + 2}ch` }" style="width: {{ max(1, strlen((string) (int) ($entry['servings'] ?? 1))) * 1.2 + 2 }}ch" class="h-11 min-w-12 border-x border-slate-200 text-center text-base font-semibold tabular-nums focus:outline-none">
                                        <button type="button" x-on:click="portions = Math.min(maxPortions, Number(portions) + 1)" x-bind:disabled="portions >= maxPortions" class="flex size-11 items-center justify-center rounded-r-xl text-slate-700 hover:bg-slate-50 disabled:opacity-40" aria-label="{{ __('ui.week_planning.more_portions') }}">
                                            <x-bladewind::icon name="plus" class="size-4" />
                                        </button>
                                    </div>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-card>

            <x-action-bar>
                <x-button :href="route('meals.index')" variant="secondary">{{ __('ui.common.cancel') }}</x-button>
                <x-button submit icon="check" :disabled="$meals->isEmpty()" :aria-label="__('ui.week_planning.save')">{{ __('ui.common.save') }}</x-button>
            </x-action-bar>
        </form>
    </x-page>
@endsection

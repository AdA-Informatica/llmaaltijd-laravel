@extends('layouts.app', ['title' => ($week->exists ? __('ui.week_planning.edit') : __('ui.week_planning.title')).' · '.config('app.name')])

@section('content')
    @php
        $selectedEntries = collect(old('entries', $formEntries))->keyBy('day');
    @endphp
    <x-meal-planning-page :title="$week->exists ? __('ui.week_planning.edit') : __('ui.week_planning.title')">
        <form action="{{ $week->exists ? route('meals.weeks.update', $week) : route('meals.weeks.store') }}" method="POST" class="space-y-6">
            @csrf
            @if ($week->exists)
                @method('PUT')
            @endif

            @if ($errors->any())
                <x-bladewind::alert type="error" :show_close_icon="false">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-bladewind::alert>
            @endif

            <div class="grid items-start gap-6 lg:grid-cols-3">
                <x-bladewind::card radius="xl" :has_shadow="false" :has_border="false" padding="p-5 sm:p-8" class="border border-slate-200 shadow-sm">
                    <h2 class="text-lg font-semibold text-slate-900">{{ __('ui.week_planning.week_and_prep_day') }}</h2>
                    <div class="mt-6 flex flex-col gap-5">
                        <div>
                            <x-bladewind::datepicker name="week_start" :label="__('ui.week_planning.week_starting')" :placeholder="__('ui.week_planning.week_starting')" :selected_value="old('week_start', $week->week_start)" format="yyyy-mm-dd" week_starts="monday" required="true" />
                        </div>
                        <div>
                            <x-bladewind::datepicker name="prep_date" :label="__('ui.week_planning.prep_day')" :placeholder="__('ui.week_planning.prep_day')" :selected_value="old('prep_date', $week->prep_date)" format="yyyy-mm-dd" week_starts="monday" required="true" />
                        </div>
                    </div>
                </x-bladewind::card>

                <x-bladewind::card radius="xl" :has_shadow="false" :has_border="false" padding="p-5 sm:p-8" class="border border-slate-200 shadow-sm lg:col-span-2">
                    <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <h2 class="text-lg font-semibold text-slate-900">{{ __('ui.week_planning.choose_meals') }}</h2>
                        <x-bladewind::button tag="a" :href="route('meals.create')" type="secondary" outline="true" icon="plus" size="small" radius="medium" :uppercasing="false" class="[&_svg]:text-slate-600!">{{ __('ui.week_planning.create_meal') }}</x-bladewind::button>
                    </div>

                    @if ($meals->isEmpty())
                        <x-bladewind::empty-state :heading="__('ui.week_planning.first_meal')" :show_image="false">
                        </x-bladewind::empty-state>
                    @else
                        <div class="mt-6 space-y-4">
                            @foreach ($prepDays as $day => $label)
                                @php
                                    $index = $loop->index;
                                    $entry = $selectedEntries->get($index + 1, []);
                                @endphp
                                <div class="rounded-xl border border-slate-200 p-4">
                                    <h3 class="mb-3 text-sm font-semibold text-slate-700">{{ $label }}</h3>
                                    <input type="hidden" name="entries[{{ $index }}][day]" value="{{ $index + 1 }}">
                                    <div class="grid grid-cols-[minmax(0,1fr)_6rem] items-end gap-3">
                                        <x-bladewind::select name="meal_day_{{ $index }}" data="manual" data_serialize_as="entries[{{ $index }}][meal_id]" :label="__('ui.week_planning.meal')" :placeholder="__('ui.week_planning.no_meal')" :selected_value="$entry['meal_id'] ?? ''" :clearable="true" :add_clearing="false">
                                            @foreach ($meals as $meal)
                                                <x-meal-select-option :meal="$meal" />
                                            @endforeach
                                        </x-bladewind::select>
                                        <x-bladewind::input name="entries[{{ $index }}][servings]" :label="__('ui.week_planning.portions')" :aria-label="__('ui.week_planning.portions').' '.$label" :selected_value="$entry['servings'] ?? 2" numeric="true" min="1" max="50" :add_clearing="false" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-bladewind::card>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:flex sm:justify-end">
                <x-bladewind::button tag="a" :href="route('meals.index')" type="secondary" outline="true" icon="x-mark" size="small" radius="medium" :uppercasing="false" class="inline-flex! min-h-11 min-w-0 items-center justify-center gap-2 [&>svg]:m-0! [&>span]:grow-0 [&_svg]:text-slate-600!">{{ __('ui.common.cancel') }}</x-bladewind::button>
                <x-bladewind::button can_submit="true" :disabled="$meals->isEmpty()" icon="check" size="small" radius="medium" :uppercasing="false" class="inline-flex! min-h-11 min-w-0 items-center justify-center gap-2 [&>svg]:m-0! [&>span]:grow-0" :aria-label="__('ui.week_planning.save')">{{ __('ui.common.save') }}</x-bladewind::button>
            </div>
        </form>
    </x-meal-planning-page>
@endsection

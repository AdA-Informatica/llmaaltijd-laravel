@extends('layouts.app', ['title' => config('app.name')])

@section('content')
    <x-page :title="$greeting.', '.auth()->user()->name" :description="ucfirst($today->translatedFormat('l j F'))">
        <div class="grid gap-4 lg:grid-cols-3 lg:gap-6">
            <div class="flex min-w-0 flex-col gap-4 lg:col-span-2 lg:gap-6">
                <x-card :title="__('ui.dashboard.today')">
                    <x-slot:actions>
                        @if ($week)
                            <a href="{{ route('meals.weeks.edit', $week) }}" class="rounded-lg px-2 py-1.5 text-sm font-semibold text-primary-700 hover:bg-primary-50">{{ __('ui.dashboard.edit_week') }}</a>
                        @endif
                    </x-slot:actions>

                    @if ($isPrepDay)
                        <p class="mb-4 flex items-center gap-2 rounded-xl bg-primary-50 px-3 py-2.5 text-sm font-medium text-primary-800">
                            <x-bladewind::icon name="sparkles" class="size-5 shrink-0" />
                            {{ __('ui.dashboard.prep_day') }}
                        </p>
                    @endif

                    @forelse ($todayMeals as $meal)
                        <article @class(['pt-4 mt-4 border-t border-slate-200' => ! $loop->first])>
                            <div class="flex items-baseline justify-between gap-3">
                                <h3 class="font-semibold text-slate-900 wrap-anywhere">{{ $meal['name'] }}</h3>
                                <span class="shrink-0 text-sm text-slate-600">{{ trans_choice('ui.week_planning.portion_count', $meal['servings']) }}</span>
                            </div>
                            <ul class="mt-3 flex flex-wrap gap-2">
                                @foreach ($meal['products'] as $product)
                                    <li class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-sm text-slate-700">{{ $product['name'] }} <span class="tabular-nums text-slate-500">{{ $product['amount'] }} {{ $product['unit'] }}</span></li>
                                @endforeach
                            </ul>
                        </article>
                    @empty
                        <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-slate-600">{{ __('ui.dashboard.today_empty') }}</p>
                            @unless ($week)
                                <x-button :href="route('meals.weeks.create')" icon="calendar-days" class="w-full sm:w-auto">{{ __('ui.dashboard.plan_week') }}</x-button>
                            @endunless
                        </div>
                    @endforelse
                </x-card>

                <div class="grid grid-cols-3 gap-3">
                    <x-stat :value="$plannedMealCount" :label="__('ui.dashboard.planned_meals')" />
                    <x-stat :value="$totalServings" :label="__('ui.dashboard.servings_total')" />
                    <x-stat :value="$uniqueIngredientCount" :label="__('ui.dashboard.ingredients_total')" />
                </div>

                <x-card :title="__('ui.dashboard.week')">
                    <x-slot:actions>
                        <a href="{{ route('meals.index') }}" class="rounded-lg px-2 py-1.5 text-sm font-semibold text-primary-700 hover:bg-primary-50">{{ __('ui.dashboard.view_week') }}</a>
                    </x-slot:actions>

                    <ol class="-my-1 divide-y divide-slate-100">
                        @foreach ($weekDays as $day)
                            @php($isToday = $day['date']->isSameDay($today))
                            <li class="flex min-h-12 items-center gap-3 py-2">
                                <span @class([
                                    'flex size-10 shrink-0 flex-col items-center justify-center rounded-xl text-xs leading-tight',
                                    'bg-primary-500 text-white' => $isToday,
                                    'bg-slate-100 text-slate-700' => ! $isToday,
                                ])>
                                    <span class="font-medium">{{ $day['date']->translatedFormat('D') }}</span>
                                    <span class="font-bold tabular-nums">{{ $day['date']->day }}</span>
                                </span>
                                <span @class(['min-w-0 flex-1 truncate', 'font-medium text-slate-900' => $day['meals'] !== [], 'text-slate-500' => $day['meals'] === []])>
                                    {{ $day['meals'] !== [] ? implode(', ', $day['meals']) : __('ui.dashboard.nothing_planned') }}
                                </span>
                            </li>
                        @endforeach
                    </ol>
                </x-card>
            </div>

            <div class="flex min-w-0 flex-col gap-4 lg:gap-6">
                <x-card :title="__('ui.dashboard.quick_actions')">
                    <div class="-mx-3 -mb-2">
                    <x-link-row :href="route('scanner.index')" icon="qr-code" :title="__('ui.dashboard.scan')" :description="__('ui.dashboard.scan_description')" class="lg:hidden" />
                    <x-link-row :href="route('meals.create')" icon="plus-circle" :title="__('ui.dashboard.new_meal')" :description="__('ui.dashboard.new_meal_description')" />
                    <x-link-row :href="$week ? route('meals.weeks.edit', $week) : route('meals.weeks.create')" icon="calendar-days" :title="$week ? __('ui.dashboard.edit_week') : __('ui.dashboard.plan_week')" :description="__('ui.dashboard.plan_week_description')" />
                    </div>
                </x-card>

                <x-card :title="__('ui.dashboard.recent')">
                    <x-slot:actions>
                        <a href="{{ route('meals.index') }}" class="rounded-lg px-2 py-1.5 text-sm font-semibold text-primary-700 hover:bg-primary-50">{{ __('ui.dashboard.all') }}</a>
                    </x-slot:actions>

                    <div class="-mx-3 -mb-2">
                        @forelse ($meals as $meal)
                            <x-link-row :href="route('meals.edit', $meal)" icon="clipboard-document-list" :title="$meal->name" :description="trans_choice('ui.meals.ingredient_count', count($meal->products ?? []))" />
                        @empty
                            <p class="px-3 pb-2 text-slate-600">{{ __('ui.dashboard.empty_meals') }}</p>
                        @endforelse
                    </div>
                </x-card>
            </div>
        </div>
    </x-page>
@endsection

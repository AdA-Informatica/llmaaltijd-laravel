@extends('layouts.app', ['title' => config('app.name')])

@section('content')
    <x-page :title="$greeting.', '.auth()->user()->name" :description="ucfirst($today->translatedFormat('l j F'))">
        <div class="grid gap-4 lg:grid-cols-3 lg:gap-6">
            <div class="flex min-w-0 flex-col gap-4 lg:col-span-2 lg:gap-6">
                <x-weekly-progress />

                <x-card :title="__('ui.dashboard.next_prep')" data-next-prep>
                    @if ($nextPrep)
                        <div class="flex items-center gap-3">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                                <x-bladewind::icon name="fire" class="size-6" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900">
                                    {{ match ($nextPrep['daysUntil']) {
                                        0 => __('ui.dashboard.prep_today'),
                                        1 => __('ui.dashboard.prep_tomorrow'),
                                        default => __('ui.dashboard.prep_in_days', ['count' => $nextPrep['daysUntil']]),
                                    } }} · {{ $nextPrep['date']->translatedFormat('l j F') }}
                                </p>
                                <p class="text-sm text-slate-600">{{ trans_choice('ui.dashboard.prep_portions', $nextPrep['servings']) }}</p>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-col gap-3">
                            @foreach ($nextPrep['menus'] as $prepMenu)
                                <article class="rounded-xl bg-slate-50 p-3 sm:p-4">
                                    <div class="flex items-center justify-between gap-3">
                                        <h3 class="font-semibold text-slate-900">{{ __('ui.week_planning.prep_day_for_week', ['week' => $prepMenu['weekStart']->isoWeek, 'year' => $prepMenu['weekStart']->isoWeekYear]) }}</h3>
                                        <a href="{{ route('meals.weeks.edit', $prepMenu['menu']) }}" class="shrink-0 rounded-lg px-2 py-1.5 text-sm font-semibold text-primary-700 hover:bg-primary-100">{{ __('ui.week_planning.view_menu') }}</a>
                                    </div>
                                    <ul class="mt-3 flex flex-wrap gap-2">
                                        @foreach ($prepMenu['meals'] as $meal)
                                            <li class="rounded-lg bg-white px-2.5 py-1.5 text-sm text-slate-700 ring-1 ring-slate-200">{{ $meal['name'] }} <span class="text-slate-500">{{ trans_choice('ui.week_planning.portion_count', $meal['servings']) }}</span></li>
                                        @endforeach
                                    </ul>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <p class="text-slate-600">{{ __('ui.dashboard.next_prep_empty') }}</p>
                        <x-button variant="secondary" icon="calendar-days" :href="route('meals.weeks.create')" class="mt-4">{{ __('ui.dashboard.plan_week') }}</x-button>
                    @endif
                </x-card>
            </div>

            <div class="flex min-w-0 flex-col gap-4 lg:gap-6">
                <x-card :title="__('ui.dashboard.this_week')" :description="__('ui.week_planning.week_number', ['week' => $weekStart->isoWeek, 'year' => $weekStart->isoWeekYear])" data-this-week>
                    @if ($week)
                        <x-slot:actions>
                            <a href="{{ route('meals.weeks.edit', $week) }}" class="rounded-lg px-2 py-1.5 text-sm font-semibold text-primary-700 hover:bg-primary-50">{{ __('ui.common.edit') }}</a>
                        </x-slot:actions>

                        <p class="font-semibold text-slate-900">{{ __('ui.dashboard.days_planned', ['count' => $plannedDayCount]) }}</p>
                        <x-bladewind::progress-bar :percentage="(int) round($plannedDayCount / 7 * 100)" shade="dark" class="mt-2" />
                        <p class="mt-3 text-sm text-slate-600">
                            {{ $openDays->isEmpty()
                                ? __('ui.dashboard.all_days_planned')
                                : __('ui.dashboard.open_days', ['days' => $openDays->map(fn ($day) => $day->isoFormat('dd D'))->join(', ')]) }}
                        </p>
                    @else
                        <p class="text-slate-600">{{ __('ui.dashboard.week_empty') }}</p>
                        <x-button variant="secondary" icon="plus" :href="route('meals.weeks.create', ['week_start' => $weekStart->toDateString()])" block class="mt-3">{{ __('ui.dashboard.plan_this_week') }}</x-button>
                    @endif

                    <div class="-mx-3 -mb-2 mt-3 border-t border-slate-100 pt-2">
                        <x-link-row
                            :href="$nextWeek ? route('meals.weeks.edit', $nextWeek) : route('meals.weeks.create', ['week_start' => $nextWeekStart->toDateString()])"
                            icon="calendar-days"
                            :title="__('ui.dashboard.next_week').' · '.__('ui.week_planning.week_number', ['week' => $nextWeekStart->isoWeek, 'year' => $nextWeekStart->isoWeekYear])"
                            :description="$nextWeek ? __('ui.dashboard.days_planned', ['count' => collect($nextWeek->entries)->pluck('date')->unique()->count()]) : __('ui.dashboard.next_week_empty')"
                        />
                    </div>
                </x-card>

                <x-card :title="__('ui.dashboard.nutrition')" :description="$portionNutriments ? __('ui.dashboard.nutrition_description') : null" data-nutrition>
                    @if ($portionNutriments)
                        <dl class="grid grid-cols-2 gap-3">
                            @foreach ($portionNutriments as $key => $nutriment)
                                <div class="rounded-xl bg-slate-50 p-3">
                                    <dt class="text-sm text-slate-600">{{ App\Enums\Nutriments::from($key)->label() }}</dt>
                                    <dd class="mt-0.5 text-lg font-bold tabular-nums text-slate-900">{{ number_format($nutriment['value'], $key === 'energy' ? 0 : 1, ',', '.') }} {{ $nutriment['unit'] }}</dd>
                                    @if ($nutriment['estimated'])
                                        <dd class="mt-1"><x-estimated-badge /></dd>
                                    @endif
                                </div>
                            @endforeach
                        </dl>
                    @else
                        <p class="text-slate-600">{{ __('ui.dashboard.nutrition_empty') }}</p>
                    @endif

                    @if ($prepScore !== null)
                        <div class="mt-4 flex items-center gap-3 border-t border-slate-100 pt-4">
                            <x-prep-score-badge :total="$prepScore" />
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900">{{ __('ui.dashboard.prep_score') }}</p>
                                <p class="text-sm text-slate-600">{{ __('ui.dashboard.prep_score_description') }}</p>
                            </div>
                        </div>
                    @endif
                </x-card>

                <livewire:product-recommendations lazy />

                <x-card :title="__('ui.dashboard.quick_actions')">
                    <div class="-mx-3 -mb-2">
                        <x-link-row :href="route('scanner.index')" icon="qr-code" :title="__('ui.dashboard.scan')" :description="__('ui.dashboard.scan_description')" class="lg:hidden" />
                        <x-link-row :href="route('meals.create')" icon="plus-circle" :title="__('ui.dashboard.new_meal')" :description="__('ui.dashboard.new_meal_description')" />
                        <x-link-row :href="route('products.index')" icon="magnifying-glass" :title="__('ui.dashboard.products')" :description="__('ui.dashboard.products_description')" />
                    </div>
                </x-card>
            </div>
        </div>
    </x-page>
@endsection

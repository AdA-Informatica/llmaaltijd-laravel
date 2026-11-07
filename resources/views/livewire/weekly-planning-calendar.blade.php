<section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6" aria-labelledby="weekly-progress-title">
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
        <div class="flex w-full min-w-0 items-center justify-between gap-2 sm:w-auto sm:justify-start">
            <div class="flex min-w-0 items-center gap-1">
                <h2 id="weekly-progress-title" class="truncate text-lg font-semibold text-slate-900">{{ $isCurrentWeek ? __('ui.week_planning.this_week') : __('ui.week_planning.week_number', ['week' => $weekStart->isoWeek, 'year' => $weekStart->isoWeekYear]) }}</h2>
                @if ($viewedMenu)
                    <a href="{{ route('meals.weeks.edit', $viewedMenu) }}" aria-label="{{ __('ui.week_planning.edit') }}" class="shrink-0 rounded-lg px-2 py-1.5 text-sm font-semibold text-primary-700 hover:bg-primary-50">{{ __('ui.common.edit') }}</a>
                @endif
            </div>

            @if (! $isCurrentWeek || ! $selectedMealDate->isSameDay($today))
                <button type="button" wire:key="return-to-today" wire:click="goToToday" wire:loading.attr="disabled" aria-label="{{ __('ui.week_planning.back_to_today') }}" class="min-h-11 shrink-0 rounded-xl px-3 text-sm font-semibold text-primary-700 hover:bg-primary-50 disabled:opacity-50">
                    {{ __('ui.week_planning.today') }}
                </button>
            @endif
        </div>

        <nav class="flex w-full items-center gap-1 sm:w-auto" aria-label="{{ __('ui.week_planning.navigation') }}">
            <button type="button" wire:key="previous-week" wire:click="previousWeek" wire:loading.attr="disabled" class="flex size-11 shrink-0 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 disabled:opacity-50" aria-label="{{ __('ui.week_planning.previous_week') }}">
                <x-bladewind::icon name="chevron-left" class="size-5" />
            </button>

            <label id="planning_date-label" for="planning_date" class="sr-only">{{ __('ui.week_planning.select_date') }}</label>
            <x-date-input id="planning_date" wire:model.live="datePicker" :value="$datePicker" class="flex-1 sm:w-48 sm:flex-none" />

            <button type="button" wire:key="next-week" wire:click="nextWeek" wire:loading.attr="disabled" class="flex size-11 shrink-0 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 disabled:opacity-50" aria-label="{{ __('ui.week_planning.next_week') }}">
                <x-bladewind::icon name="chevron-right" class="size-5" />
            </button>
        </nav>
    </div>

    <ol class="mt-4 grid grid-cols-7 gap-1 sm:gap-2">
        @for ($offset = 0; $offset < 7; $offset++)
            @php
                $date = $weekStart->addDays($offset);
                $dayMeals = $mealsByDay->get($date->format('l'), collect());
                $isSelected = $date->isSameDay($selectedMealDate);
                $isToday = $date->isSameDay($today);
                $isPrepDay = $prepDates->contains($date->toDateString());
            @endphp
            <li wire:key="weekday-{{ $offset + 1 }}" class="min-w-0">
                <button type="button" wire:click="selectDay({{ $offset + 1 }})" wire:loading.attr="disabled" aria-pressed="{{ $isSelected ? 'true' : 'false' }}" aria-controls="selected-day-meals"
                    aria-label="{{ ucfirst($date->translatedFormat('l j F')) }}: {{ $dayMeals->isNotEmpty() ? $dayMeals->pluck('name')->join(', ') : __('ui.week_planning.no_meal') }}{{ $isPrepDay ? ', '.__('ui.week_planning.prep_day') : '' }}"
                    @class([
                        'flex h-full min-h-18 w-full flex-col items-center gap-1 rounded-xl border px-1 py-2 transition-colors disabled:opacity-60 sm:min-h-28 sm:items-start sm:px-3',
                        'border-primary-500 bg-primary-500 text-white' => $isSelected,
                        'border-primary-300 bg-primary-50 text-primary-800' => ! $isSelected && $isToday,
                        'border-slate-200 text-slate-700 hover:border-primary-300 hover:bg-slate-50' => ! $isSelected && ! $isToday,
                    ])>
                    <span class="flex flex-col items-center sm:w-full sm:flex-row sm:justify-between">
                        <time datetime="{{ $date->toDateString() }}" @if ($isToday) aria-current="date" @endif class="flex flex-col items-center leading-tight sm:flex-row sm:gap-1">
                            <span class="text-xs font-medium sm:text-sm">{{ $date->translatedFormat('D') }}</span>
                            <span class="text-lg font-bold tabular-nums sm:text-sm">{{ $date->day }}</span>
                        </time>
                        @if ($isPrepDay)
                            <x-bladewind::icon name="fire" class="hidden size-4 shrink-0 sm:block" data-prep-day />
                        @endif
                    </span>
                    <span class="flex h-4 items-center gap-1 sm:hidden" aria-hidden="true">
                        @if ($dayMeals->isNotEmpty())
                            <span class="size-1.5 rounded-full bg-current"></span>
                        @endif
                        @if ($isPrepDay)
                            <x-bladewind::icon name="fire" class="size-4" />
                        @endif
                    </span>
                    <span @class([
                        'hidden text-left text-sm leading-snug wrap-anywhere sm:line-clamp-3',
                        'font-medium' => $dayMeals->isNotEmpty(),
                        'opacity-70' => $dayMeals->isEmpty(),
                    ])>
                        {{ $dayMeals->isNotEmpty() ? $dayMeals->pluck('name')->join(', ') : __('ui.week_planning.no_meal') }}
                    </span>
                </button>
            </li>
        @endfor
    </ol>

    <div id="selected-day-meals" class="mt-5 border-t border-slate-100 pt-5" aria-live="polite" aria-atomic="true">
        <h3 class="font-semibold text-slate-900">{{ ucfirst($selectedMealDate->translatedFormat('l j F')) }}</h3>

        <div class="mt-3 flex flex-col gap-4">
            @foreach ($selectedPrepMenus as $prepMenu)
                @php($prepWeek = \Carbon\CarbonImmutable::parse($prepMenu->week_start))
                <article wire:key="prep-menu-{{ $prepMenu->getKey() }}" class="rounded-xl border border-primary-200 bg-primary-50 p-3 sm:p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-2">
                            <x-bladewind::icon name="fire" class="mt-0.5 size-5 shrink-0 text-primary-700" />
                            <div class="min-w-0">
                                <h4 class="font-semibold text-primary-900">{{ __('ui.week_planning.prep_day') }}</h4>
                                <p class="text-sm text-primary-800">{{ __('ui.week_planning.prep_day_for_week', ['week' => $prepWeek->isoWeek, 'year' => $prepWeek->isoWeekYear]) }}</p>
                            </div>
                        </div>
                        <a href="{{ route('meals.weeks.edit', $prepMenu) }}" class="shrink-0 rounded-lg px-2 py-1.5 text-sm font-semibold text-primary-700 hover:bg-primary-100">{{ __('ui.week_planning.view_menu') }}</a>
                    </div>
                    <ul class="mt-3 flex flex-wrap gap-2">
                        @foreach (collect($prepMenu->entries)->groupBy('meal_id') as $mealEntries)
                            <li class="rounded-lg bg-white px-2.5 py-1.5 text-sm text-slate-700 ring-1 ring-primary-200">{{ $mealEntries->first()['name'] }} <span class="text-slate-500">{{ trans_choice('ui.week_planning.portion_count', $mealEntries->sum('servings')) }}</span></li>
                        @endforeach
                    </ul>
                </article>
            @endforeach

            @forelse ($selectedMeals as $meal)
                <article wire:key="selected-meal-{{ $selectedDate }}-{{ $meal['meal_id'] }}" class="rounded-xl bg-slate-50 p-3 sm:p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h4 class="font-semibold text-slate-900 wrap-anywhere">{{ $meal['name'] }}</h4>
                            <p class="text-sm text-slate-600">{{ trans_choice('ui.week_planning.portion_count', $meal['servings']) }}</p>
                        </div>
                        <a href="{{ route('meals.weeks.edit', $selectedMenu) }}" class="shrink-0 rounded-lg px-2 py-1.5 text-sm font-semibold text-primary-700 hover:bg-primary-100">{{ __('ui.common.edit') }}</a>
                    </div>
                    <ul class="mt-3 flex flex-wrap gap-2">
                        @foreach ($meal['products'] as $product)
                            <li class="rounded-lg bg-white px-2.5 py-1.5 text-sm text-slate-700 ring-1 ring-slate-200">{{ $product['name'] }} <span class="tabular-nums text-slate-500">{{ $product['amount'] }} {{ $product['unit'] }}</span></li>
                        @endforeach
                    </ul>
                </article>
            @empty
                <p class="text-slate-600">{{ __('ui.week_planning.no_meal_for_day') }}</p>
            @endforelse
        </div>
    </div>
</section>

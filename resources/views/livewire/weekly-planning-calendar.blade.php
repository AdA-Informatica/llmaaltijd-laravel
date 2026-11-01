<section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8" aria-labelledby="weekly-progress-title">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <h2 id="weekly-progress-title" class="text-xl font-bold">{{ $isCurrentWeek ? __('ui.week_planning.this_week') : __('ui.week_planning.week_number', ['week' => $weekStart->isoWeek, 'year' => $weekStart->isoWeekYear]) }}</h2>
            @if ($viewedMenu)
                <a href="{{ route('meals.weeks.edit', $viewedMenu) }}" class="rounded-xl px-3 py-2 text-sm font-medium text-[#467655] hover:bg-[#eaf3e9]">{{ __('ui.week_planning.edit') }}</a>
            @endif
        </div>

        <nav class="flex min-w-0 flex-wrap items-center gap-2" aria-label="{{ __('ui.week_planning.navigation') }}">
            @if (! $isCurrentWeek || ! $selectedMealDate->isSameDay($today))
                <button type="button" wire:key="return-to-today" wire:click="goToToday" wire:loading.attr="disabled" class="rounded-xl px-3 py-2 text-sm font-medium text-[#467655] hover:bg-[#eaf3e9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#467655] disabled:opacity-50">
                    {{ __('ui.week_planning.back_to_today') }}
                </button>
            @endif

            <div wire:key="week-navigation-controls" class="flex min-w-0 flex-1 items-center gap-1">
                <button type="button" wire:key="previous-week" wire:click="previousWeek" wire:loading.attr="disabled" class="flex size-10 shrink-0 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#467655] disabled:opacity-50" aria-label="{{ __('ui.week_planning.previous_week') }}">
                    <x-bladewind::icon name="chevron-left" class="size-5" />
                </button>

                <label for="planning_date" class="sr-only">{{ __('ui.week_planning.select_date') }}</label>
                <div wire:key="calendar-date-picker" wire:ignore x-data
                     x-on:change="$wire.$set('datePicker', $event.target.value)"
                     x-effect="$el.querySelector('input').value = $wire.datePicker"
                     class="w-44 min-w-0 [&_.bw-input-wrapper]:mb-0">
                    <x-bladewind::datepicker
                        name="planning_date"
                        :selected_value="$datePicker"
                        label=""
                        :placeholder="__('ui.week_planning.select_date')"
                        format="yyyy-mm-dd"
                        week_starts="monday"
                        size="small"
                        class="rounded-xl"
                    />
                </div>

                <button type="button" wire:key="next-week" wire:click="nextWeek" wire:loading.attr="disabled" class="flex size-10 shrink-0 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#467655] disabled:opacity-50" aria-label="{{ __('ui.week_planning.next_week') }}">
                    <x-bladewind::icon name="chevron-right" class="size-5" />
                </button>
            </div>
        </nav>
    </div>

    <ol class="mt-6 grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
        @for ($offset = 0; $offset < 7; $offset++)
            @php
                $date = $weekStart->addDays($offset);
                $dayMeals = $mealsByDay->get($date->format('l'), collect());
                $isSelected = $date->isSameDay($selectedMealDate);
            @endphp
            <li wire:key="weekday-{{ $offset + 1 }}" class="min-w-0">
                <button type="button" wire:click="selectDay({{ $offset + 1 }})" wire:loading.attr="disabled" aria-pressed="{{ $isSelected ? 'true' : 'false' }}" aria-controls="selected-day-meals"
                    @class([
                        'flex h-full min-h-28 w-full flex-col gap-3 rounded-2xl border p-4 text-left transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#467655] disabled:opacity-50',
                        'border-[#5b956e] bg-[#f4f8f2] ring-1 ring-[#5b956e]' => $isSelected,
                        'border-slate-200 hover:border-[#a9c5ae] hover:bg-slate-50' => ! $isSelected,
                    ])>
                    <time datetime="{{ $date->toDateString() }}" @if ($date->isSameDay($today)) aria-current="date" @endif
                        @class(['text-sm', 'text-slate-400 line-through' => $date->isBefore($today), 'text-slate-500' => ! $date->isBefore($today)])>
                        {{ $date->translatedFormat('D j') }}
                    </time>
                    <span @class(['line-clamp-2 text-sm font-medium wrap-anywhere', 'text-slate-800' => $dayMeals->isNotEmpty(), 'text-slate-400' => $dayMeals->isEmpty()])>
                        {{ $dayMeals->isNotEmpty() ? $dayMeals->pluck('name')->join(', ') : __('ui.week_planning.no_meal') }}
                    </span>
                </button>
            </li>
        @endfor
    </ol>

    <div id="selected-day-meals" class="mt-6 border-t border-slate-100 pt-6" aria-live="polite" aria-atomic="true">
        <h3 class="text-sm font-medium text-slate-500">{{ ucfirst($selectedMealDate->translatedFormat('l j F')) }}</h3>

        <div class="mt-3 flex flex-col gap-5">
            @forelse ($selectedMeals as $meal)
                <article wire:key="selected-meal-{{ $selectedDate }}-{{ $meal['meal_id'] }}" class="flex flex-col gap-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-col gap-1">
                            <h4 class="text-xl font-semibold text-slate-900">{{ $meal['name'] }}</h4>
                            <p class="text-sm text-slate-500">{{ $meal['servings'] }} {{ __('ui.meals.servings') }}</p>
                        </div>
                        <a href="{{ route('meals.weeks.edit', $selectedMenu) }}" class="rounded-xl px-3 py-2 text-sm font-medium text-[#467655] hover:bg-[#eaf3e9]">{{ __('ui.week_planning.edit') }}</a>
                    </div>
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($meal['ingredients'] as $ingredient)
                            <li class="rounded-xl bg-slate-50 px-3 py-2 text-sm text-slate-600">{{ $ingredient['label'] }} <span class="text-slate-400">{{ $ingredient['quantity'] }} {{ $ingredient['unit'] }}</span></li>
                        @endforeach
                    </ul>
                </article>
            @empty
                <p class="text-sm text-slate-400">{{ __('ui.week_planning.no_meal_for_day') }}</p>
            @endforelse
        </div>
    </div>
</section>

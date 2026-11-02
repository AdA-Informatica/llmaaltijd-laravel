@extends('layouts.app', ['title' => config('app.name')])

@section('content')

    <main class="mx-auto min-h-[calc(100dvh-4rem-env(safe-area-inset-bottom))] max-w-7xl px-6 py-8 lg:min-h-[calc(100vh-4rem)]">
        <div class="mt-8">
            <h2 class="text-[#5b956e] text-[1.3rem] font-medium font-sans flex items-center gap-1">
                <span>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#5b956e" class="size-8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456ZM16.894 20.567 16.5 21.75l-.394-1.183a2.25 2.25 0 0 0-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 0 0 1.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 0 0 1.423 1.423l1.183.394-1.183.394a2.25 2.25 0 0 0-1.423 1.423Z" />
                    </svg>
                </span>
                {{ __('ui.dashboard.subtitle') }}
            </h2>
            <h1 class="font-bold text-4xl mt-2">{{ $greeting }}, {{ auth()->user()->name }}</h1>
            <p class="text-gray-500 mt-2">{{ __('ui.dashboard.title_description') }}</p>
        </div>

        <section class="flex flex-col md:flex-row mt-6 items-center justify-between gap-3">
            <div class="border border-slate-200 rounded-2xl p-4 w-full">
                <div class="flex justify-between">
                    <div class="p-3 rounded-2xl bg-[#eaf3e9]">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#467655" class="size-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.25v-1.5m0 1.5c-1.355 0-2.697.056-4.024.166C6.845 8.51 6 9.473 6 10.608v2.513m6-4.871c1.355 0 2.697.056 4.024.166C17.155 8.51 18 9.473 18 10.608v2.513M15 8.25v-1.5m-6 1.5v-1.5m12 9.75-1.5.75a3.354 3.354 0 0 1-3 0 3.354 3.354 0 0 0-3 0 3.354 3.354 0 0 1-3 0 3.354 3.354 0 0 0-3 0 3.354 3.354 0 0 1-3 0L3 16.5m15-3.379a48.474 48.474 0 0 0-6-.371c-2.032 0-4.034.126-6 .371m12 0c.39.049.777.102 1.163.16 1.07.16 1.837 1.094 1.837 2.175v5.169c0 .621-.504 1.125-1.125 1.125H4.125A1.125 1.125 0 0 1 3 20.625v-5.17c0-1.08.768-2.014 1.837-2.174A47.78 47.78 0 0 1 6 13.12M12.265 3.11a.375.375 0 1 1-.53 0L12 2.845l.265.265Zm-3 0a.375.375 0 1 1-.53 0L9 2.845l.265.265Zm6 0a.375.375 0 1 1-.53 0L15 2.845l.265.265Z" />
                        </svg>
                    </div>

                    <p class="text-gray-500 text-[0.8rem] font-medium">{{ __('ui.dashboard.week') }}</p>
                </div>

                <div class="flex flex-col gap-2 mt-5">
                    <h2 class="text-[#24452d] text-[1.6rem] font-bold">{{ $plannedMealCount }}</h2>
                    <p class="font-medium text-[#314158] text-[1rem]">{{ __('ui.dashboard.planned_meals') }}</p>
                    <p class="text-gray-500 text-sm">{{ __('ui.dashboard.planned_meals_description') }}</p>
                </div>
            </div>

            <div class="border border-slate-200 rounded-2xl p-4 w-full">
                <div class="flex justify-between">
                    <div class="p-3 rounded-2xl bg-[#eaf3e9]">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#467655" class="size-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                        </svg>
                    </div>

                    <p class="text-gray-500 text-[0.8rem] font-medium">{{ __('ui.dashboard.week') }}</p>
                </div>

                <div class="flex flex-col gap-2 mt-5">
                    <h2 class="text-[#24452d] text-[1.6rem] font-bold">{{ $totalServings }}</h2>
                    <p class="font-medium text-[#314158] text-[1rem]">{{ __('ui.dashboard.servings_total') }}</p>
                    <p class="text-gray-500 text-sm">{{ __('ui.dashboard.servings_total_description') }}</p>
                </div>
            </div>

            <div class="border border-slate-200 rounded-2xl p-4 w-full">
                <div class="flex justify-between">
                    <div class="p-3 rounded-2xl bg-[#eaf3e9]">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#467655" class="size-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
                        </svg>
                    </div>

                    <p class="text-gray-500 text-[0.8rem] font-medium">{{ __('ui.dashboard.week') }}</p>
                </div>

                <div class="flex flex-col gap-2 mt-5">
                    <h2 class="text-[#24452d] text-[1.6rem] font-bold">{{ $uniqueIngredientCount }}</h2>
                    <p class="font-medium text-[#314158] text-[1rem]">{{ __('ui.dashboard.ingredients_total') }}</p>
                    <p class="text-gray-500 text-sm">{{ __('ui.dashboard.ingredients_total_description') }}</p>
                </div>
            </div>
        </section>

        <section class="mt-8 gap-5 items-start grid grid-cols-1 md:grid-cols-3">
            <div class="border border-slate-200 rounded-2xl p-6 min-w-0 md:col-span-2">
                <div class="flex justify-between items-start">
                    <div class="flex flex-col gap-2">
                        <h3 class="text-[#5b956e] text-[1.1rem] font-medium">{{ __('ui.dashboard.planning') }}</h3>
                        <h2 class="font-bold text-2xl">{{ __('ui.dashboard.week') }}</h2>
                    </div>

                    <div class="p-3 rounded-2xl bg-[#eaf3e9]">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#467655" class="size-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5m-9-6h.008v.008H12v-.008ZM12 15h.008v.008H12V15Zm0 2.25h.008v.008H12v-.008ZM9.75 15h.008v.008H9.75V15Zm0 2.25h.008v.008H9.75v-.008ZM7.5 15h.008v.008H7.5V15Zm0 2.25h.008v.008H7.5v-.008Zm6.75-4.5h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V15Zm0 2.25h.008v.008h-.008v-.008Zm2.25-4.5h.008v.008H16.5v-.008Zm0 2.25h.008v.008H16.5V15Z" />
                        </svg>
                    </div>
                </div>

                @foreach ($prepDays as $prepDay)
                    <div class="flex flex-col {{ $loop->first ? 'mt-8' : 'mt-6 border-t border-slate-200' }}">
                        <div class="flex gap-8 items-center {{ $loop->first ? '' : 'mt-5' }}">
                            <p class="w-24 shrink-0 text-[#7b748e]">{{ $prepDay->label() }}</p>

                            <div class="flex flex-wrap items-center gap-3">
                                @forelse ($mealsByDay->get($prepDay->value, collect()) as $meal)
                                    <div class="p-3 bg-[#f4f8f2] items-center flex gap-5 rounded-2xl">
                                        <div class="bg-[#5b956e] p-2 rounded-2xl">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.0" stroke="#FFFFFF" class="size-5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                            </svg>
                                        </div>

                                        <p class="text-[#7b748e] font-medium">{{ $meal->name }}</p>
                                    </div>

                                @empty
                                    <div class="p-3 items-center flex gap-5 rounded-2xl">
                                        <p class="text-gray-500 text-[0.9rem]">
                                            {{ __('ui.dashboard.empty_planning') }}
                                        </p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <aside class="min-w-0 space-y-5 md:col-span-1">
                <div class="rounded-3xl bg-[#eaf3e9] p-6 min-w-0 shadow-sm">
                    <p class="text-[#467655] font-medium">{{ __('ui.dashboard.slag') }}</p>
                    <h2 class="text-[#24452d] font-bold text-2xl mt-3">{{ __('ui.dashboard.slag_title') }}</h2>

                    <div class="flex flex-col mt-3">
                        <a href="{{ route('meals.create') }}" class="flex items-center bg-[#fdfefd] hover:bg-[#f7faf6] rounded-3xl p-3 justify-between">
                            <div class="flex gap-3">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#467655" class="size-6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>

                                <p class="text-[rem]  font-medium">{{ __('ui.dashboard.new_meal') }}</p>
                            </div>

                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#24452d" class="size-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </a>
                    </div>

                    <div class="flex flex-col mt-3">
                        <a href="{{ route('meals.index') }}" class="flex items-center hover:bg-[#f7faf6] rounded-3xl p-3 justify-between">
                            <div class="flex gap-3">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#467655" class="size-6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.25v-1.5m0 1.5c-1.355 0-2.697.056-4.024.166C6.845 8.51 6 9.473 6 10.608v2.513m6-4.871c1.355 0 2.697.056 4.024.166C17.155 8.51 18 9.473 18 10.608v2.513M15 8.25v-1.5m-6 1.5v-1.5m12 9.75-1.5.75a3.354 3.354 0 0 1-3 0 3.354 3.354 0 0 0-3 0 3.354 3.354 0 0 1-3 0 3.354 3.354 0 0 0-3 0 3.354 3.354 0 0 1-3 0L3 16.5m15-3.379a48.474 48.474 0 0 0-6-.371c-2.032 0-4.034.126-6 .371m12 0c.39.049.777.102 1.163.16 1.07.16 1.837 1.094 1.837 2.175v5.169c0 .621-.504 1.125-1.125 1.125H4.125A1.125 1.125 0 0 1 3 20.625v-5.17c0-1.08.768-2.014 1.837-2.174A47.78 47.78 0 0 1 6 13.12M12.265 3.11a.375.375 0 1 1-.53 0L12 2.845l.265.265Zm-3 0a.375.375 0 1 1-.53 0L9 2.845l.265.265Zm6 0a.375.375 0 1 1-.53 0L15 2.845l.265.265Z" />
                                </svg>

                                <p class="text-[rem]  font-medium">{{ __('ui.dashboard.all_meals') }}</p>
                            </div>

                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#24452d" class="size-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </a>
                    </div>

                    <div class="flex flex-col mt-3">
                        <a href="{{ route('account.index') }}" class="flex items-center hover:bg-[#f7faf6] rounded-3xl p-3 justify-between">
                            <div class="flex gap-3">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#467655" class="size-6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                </svg>

                                <p class="text-[rem]  font-medium">{{ __('ui.dashboard.profile') }}</p>
                            </div>

                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#24452d" class="size-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </a>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex justify-between">
                        <h2 class="font-bold text-[#0f172b] text-[1.2rem]">{{ __('ui.dashboard.recent') }}</h2>

                        <a href="{{ route('meals.index') }}" class="flex gap-3 text-[#467655] font-medium">
                            {{ __('ui.dashboard.all') }}

                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="#467655" class="size-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                    </div>

                    <div class="flex flex-col mt-3">
                        @forelse($meals as $meal)
                            <div class="border-t border-slate-200 pb-2 first:border-t-0">
                                <p class="font-medium text-[#0f172b] text-[1rem] mt-3">{{ $meal->name }}</p>
                                <p class="text-[0.9rem] text-gray-400">{{ $meal->created_at->locale('nl')->translatedFormat('l') }} · {{ $meal->servings }} {{ __('ui.dashboard.servings') }}</p>
                                <x-nutriments-total :nutriments="$meal->nutriments ?? []" />
                            </div>

                            <div class="flex flex-wrap gap-2 mb-3">
                                @foreach ($meal->products ?? [] as $ingredient)
                                    <label for="ingredient" class="text-[#467655] bg-[#f4f8f2] p-2 rounded-2xl text-[0.8rem] font-sans">{{ $ingredient['name'] }}</label>
                                @endforeach
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 mt-3">
                                {{ __('ui.dashboard.empty_meals') }}
                            </p>
                        @endforelse
                    </div>
                </div>
            </aside>

        </section>

    </main>

@endsection

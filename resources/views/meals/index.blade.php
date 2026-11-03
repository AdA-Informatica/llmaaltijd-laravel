@extends('layouts.app', ['title' => __('ui.meals.title').' · '.config('app.name')])

@section('content')
    <main class="mx-auto min-h-[calc(100dvh-4rem-env(safe-area-inset-bottom))] max-w-7xl px-6 py-8 lg:min-h-[calc(100vh-4rem)]">

        <header class="mt-5 flex flex-col gap-2">
            <p class="text-[1.3rem] font-medium text-[#5b956e]">{{ __('ui.meals.planning') }}</p>
            <h1 class="text-3xl font-bold">{{ __('ui.meals.title') }}</h1>
            <p class="text-slate-500">{{ __('ui.meals.planning_description') }}</p>
        </header>

        <x-weekly-progress class="mt-8" />

        <section class="mt-6 grid gap-5 md:grid-cols-2" aria-label="{{ __('ui.week_planning.start') }}">
            <a href="{{ route('meals.weeks.create') }}" class="group flex flex-col gap-6 rounded-3xl border border-[#d7e6d4] bg-[#eaf3e9] p-6 transition-colors hover:bg-[#deecdc] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#467655] sm:p-8">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-white/80 text-[#467655]">
                    <x-bladewind::icon name="calendar-days" class="size-7" />
                </span>
                <div class="flex flex-col gap-2">
                    <h2 class="text-2xl font-bold text-[#24452d]">{{ __('ui.week_planning.title') }}</h2>
                    <p class="max-w-md leading-relaxed text-[#467655]">{{ __('ui.week_planning.card_description') }}</p>
                </div>
                <span class="mt-auto flex items-center justify-between gap-3 font-semibold text-[#24452d]">
                    {{ __('ui.week_planning.create') }}
                    <x-bladewind::icon name="arrow-right" class="size-5 transition-transform group-hover:translate-x-1" />
                </span>
            </a>

            <a href="{{ route('meals.create') }}" class="group flex flex-col gap-6 rounded-3xl border border-[#e0daf9] bg-[#eeeafd] p-6 transition-colors hover:bg-[#e5defb] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#534394] sm:p-8">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-white/80 text-[#534394]">
                    <x-bladewind::icon name="plus" class="size-7" />
                </span>
                <div class="flex flex-col gap-2">
                    <h2 class="text-2xl font-bold text-[#362861]">{{ __('ui.meals.empty_action') }}</h2>
                    <p class="max-w-md leading-relaxed text-[#6c5b91]">{{ __('ui.week_planning.meal_description') }}</p>
                </div>
                <span class="mt-auto flex items-center justify-between gap-3 font-semibold text-[#362861]">
                    {{ __('ui.meals.new') }}
                    <x-bladewind::icon name="arrow-right" class="size-5 transition-transform group-hover:translate-x-1" />
                </span>
            </a>
        </section>

        <section class="mt-10" aria-labelledby="saved-meals-title" x-data="{ mealToDelete: null }">
            <header class="flex flex-col gap-1">
                <h2 id="saved-meals-title" class="text-xl font-bold">{{ __('ui.meals.saved') }}</h2>
                <p class="text-slate-500">{{ __('ui.meals.saved_description') }}</p>
            </header>

            @if ($meals->isEmpty())
                <p class="mt-4 rounded-2xl border border-dashed border-slate-200 p-6 text-center text-sm text-slate-400">{{ __('ui.meals.empty') }}</p>
            @else
                <ul class="mt-4 grid gap-3 md:grid-cols-2">
                    @foreach ($meals as $meal)
                        <li class="flex min-w-0 flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="line-clamp-2 text-lg font-semibold text-slate-900 wrap-anywhere">{{ $meal->name }}</h3>
                                    <p class="text-sm text-slate-500">{{ trans_choice('ui.meals.ingredient_count', count($meal->products ?? [])) }}</p>
                                </div>
                                <div class="flex shrink-0 gap-1">
                                    <a href="{{ route('meals.edit', $meal) }}" aria-label="{{ __('ui.meals.edit_named', ['meal' => $meal->name]) }}" class="flex size-11 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#467655]">
                                        <x-bladewind::icon name="pencil-square" class="size-5" />
                                    </a>
                                    <button type="button" aria-label="{{ __('ui.meals.delete_named', ['meal' => $meal->name]) }}" x-on:click="mealToDelete = { name: @js($meal->name), action: @js(route('meals.destroy', $meal)) }; showModal('delete-meal')" class="flex size-11 items-center justify-center rounded-xl text-red-500 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-500">
                                        <x-bladewind::icon name="trash" class="size-5" />
                                    </button>
                                </div>
                            </div>

                            @if (($meal->products ?? []) !== [])
                                <ul class="flex flex-wrap gap-2">
                                    @foreach ($meal->products as $product)
                                        <li class="rounded-xl bg-slate-50 px-3 py-2 text-sm text-slate-600">{{ $product['name'] }} <span class="text-slate-400">{{ $product['amount'] }} {{ $product['unit'] }}</span></li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            <x-bladewind::modal name="delete-meal" size="small" show_action_buttons="false" show_close_icon="true">
                <div class="mb-4 -mt-3">
                    <h3 class="text-xl font-bold text-slate-900">{{ __('ui.meals.delete_confirm') }}</h3>
                    <p class="text-slate-500"><span class="font-medium text-slate-700" x-text="mealToDelete?.name"></span> {{ __('ui.meals.delete_description') }}</p>
                </div>

                <form method="POST" x-bind:action="mealToDelete?.action" class="mt-3 flex flex-col gap-3 sm:flex-row">
                    @csrf
                    @method('DELETE')
                    <button type="button" onclick="hideModal('delete-meal')" x-on:click="mealToDelete = null" class="flex-1 rounded-xl border border-slate-300 px-2 py-2 font-medium text-slate-700 transition-colors hover:bg-slate-50">
                        {{ __('ui.common.cancel') }}
                    </button>
                    <button type="submit" class="flex-1 rounded-xl bg-red-600 px-4 py-2 font-medium text-white transition-colors hover:bg-red-700">
                        {{ __('ui.common.delete') }}
                    </button>
                </form>
            </x-bladewind::modal>
        </section>
    </main>
@endsection

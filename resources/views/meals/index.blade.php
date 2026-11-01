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

    </main>
@endsection

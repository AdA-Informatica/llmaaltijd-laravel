@props(['title'])

<main {{ $attributes->class(['mx-auto min-h-[calc(100dvh-4rem-env(safe-area-inset-bottom))] max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:min-h-[calc(100vh-4rem)]']) }}>
    <header class="grid grid-cols-[2.75rem_minmax(0,1fr)_2.75rem] items-center gap-2 lg:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)]">
        <a href="{{ route('meals.index') }}" aria-label="{{ __('ui.week_planning.back_meals') }}" class="inline-flex min-h-11 min-w-11 items-center justify-center gap-2 justify-self-start rounded-lg text-slate-600 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 lg:justify-start">
            <x-bladewind::icon name="chevron-left" class="size-5 shrink-0" />
            <span class="hidden text-sm font-medium lg:inline">{{ __('ui.week_planning.back_meals') }}</span>
        </a>
        <h1 class="text-center text-xl font-bold sm:text-2xl lg:text-3xl">{{ $title }}</h1>
    </header>

    <div class="mt-6 sm:mt-8">
        {{ $slot }}
    </div>
</main>

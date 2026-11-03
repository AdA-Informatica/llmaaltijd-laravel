@props(['title', 'description'])

{{-- Shared shell for the login and registration screens. --}}
<main class="mx-auto flex min-h-dvh w-full max-w-md flex-col justify-center px-4 py-10 sm:px-6">
    <div class="flex items-center gap-3">
        <x-app-logo class="size-11" />
        <div>
            <p class="text-lg font-bold text-slate-900">{{ config('app.name') }}</p>
            <p class="text-sm text-slate-600">{{ __('ui.auth.tagline') }}</p>
        </div>
    </div>

    <x-card class="mt-8" padding="p-5 sm:p-8">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
        <p class="mt-1 text-slate-600">{{ $description }}</p>

        <div class="mt-6">
            {{ $slot }}
        </div>
    </x-card>

    @isset($footer)
        <p class="mt-6 text-center text-slate-600">{{ $footer }}</p>
    @endisset
</main>

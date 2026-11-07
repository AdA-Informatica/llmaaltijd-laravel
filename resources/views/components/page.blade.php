@props([
    'title',
    'description' => null,
    'back' => null,
    'backLabel' => null,
    'width' => 'wide',
])

{{-- Page shell: one header pattern (optional back control, title, description, actions) and one content width per page type. --}}
<main {{ $attributes->class([
    'mx-auto w-full px-4 pt-4 pb-8 sm:px-6 sm:pt-8 lg:pb-12',
    'max-w-6xl' => $width === 'wide',
    'max-w-2xl' => $width === 'narrow',
]) }}>
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="flex min-w-0 items-start gap-2">
            @if ($back)
                <a href="{{ $back }}" aria-label="{{ $backLabel ?? __('ui.common.back') }}" class="-ml-2 flex size-11 shrink-0 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900">
                    <x-bladewind::icon name="chevron-left" class="size-6" />
                </a>
            @endif
            <div class="min-w-0 pt-1.5">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 wrap-anywhere sm:text-3xl">{{ $title }}</h1>
                @if ($description)
                    <p class="mt-1 text-slate-600">{{ $description }}</p>
                @endif
            </div>
        </div>

        @isset($actions)
            <div class="flex shrink-0 flex-wrap gap-2 [&>*]:flex-1 sm:[&>*]:flex-none">
                {{ $actions }}
            </div>
        @endisset
    </header>

    <div class="mt-6 sm:mt-8">
        {{ $slot }}
    </div>
</main>

@props([
    'title' => null,
    'description' => null,
    'padding' => 'p-4 sm:p-6',
])

{{-- The standard surface: a flat BladewindUI card with a border and an optional header with actions. --}}
<x-bladewind::card :has_shadow="false" radius="large" :padding="$padding" {{ $attributes->class(['min-w-0 border-slate-200']) }}>
    @if ($title || isset($actions))
        <div class="mb-4 flex items-start justify-between gap-3">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-lg font-semibold text-slate-900">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="mt-0.5 text-sm text-slate-600">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex shrink-0 items-center gap-1">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    {{ $slot }}
</x-bladewind::card>

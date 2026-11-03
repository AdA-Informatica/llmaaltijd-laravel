@props([
    'href',
    'icon',
    'title',
    'description' => null,
])

{{-- A full-width tappable row: icon, label, optional description and a chevron. --}}
<a href="{{ $href }}" {{ $attributes->class(['group flex min-h-14 items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-slate-50']) }}>
    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
        <x-bladewind::icon :name="$icon" class="size-5" />
    </span>
    <span class="min-w-0 flex-1">
        <span class="block font-medium text-slate-900">{{ $title }}</span>
        @if ($description)
            <span class="block text-sm text-slate-600">{{ $description }}</span>
        @endif
    </span>
    <x-bladewind::icon name="chevron-right" class="size-5 shrink-0 text-slate-400 transition-transform group-hover:translate-x-0.5" />
</a>

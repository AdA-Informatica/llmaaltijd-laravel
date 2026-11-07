@props(['message'])

{{-- A short success message that floats above the tab bar and dismisses itself; it is announced politely to screen readers. --}}
<div
    x-data="{ visible: true }"
    x-init="setTimeout(() => visible = false, 5000)"
    x-show="visible"
    x-transition.opacity.duration.200ms
    role="status"
    {{ $attributes->class(['fixed inset-x-4 bottom-6 z-50 mx-auto max-w-md']) }}
>
    <div class="flex items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-white shadow-lg">
        <x-bladewind::icon name="check-circle" type="solid" class="size-6 shrink-0 text-primary-300" />
        <p class="flex-1 text-sm font-medium">{{ $message }}</p>
        <button type="button" x-on:click="visible = false" aria-label="{{ __('ui.common.close') }}" class="-mr-1 flex size-9 items-center justify-center rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">
            <x-bladewind::icon name="x-mark" class="size-5" />
        </button>
    </div>
</div>

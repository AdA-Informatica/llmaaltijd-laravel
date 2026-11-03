{{-- Form actions: a sticky bar above the safe area on phones, a right-aligned row on larger screens. Pages using it hide the tab bar. --}}
<div {{ $attributes->class([
    'fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-sheet backdrop-blur',
    'sm:static sm:z-auto sm:mt-8 sm:border-0 sm:bg-transparent sm:p-0 sm:shadow-none sm:backdrop-blur-none',
]) }}>
    <div class="mx-auto grid max-w-2xl grid-cols-2 gap-3 sm:flex sm:max-w-none sm:justify-end">
        {{ $slot }}
    </div>
</div>

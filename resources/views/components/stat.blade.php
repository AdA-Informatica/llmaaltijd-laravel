@props([
    'label',
    'value',
])

{{-- A compact number tile; three fit side by side on a phone. --}}
<div {{ $attributes->class(['min-w-0 rounded-2xl border border-slate-200 bg-white p-3 sm:p-4']) }}>
    <p class="text-2xl font-bold tabular-nums text-slate-900 sm:text-3xl">{{ $value }}</p>
    <p class="mt-0.5 text-sm leading-snug text-slate-600">{{ $label }}</p>
</div>

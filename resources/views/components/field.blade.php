@props([
    'label',
    'for',
    'hint' => null,
    'error' => null,
])

{{-- A form field with its label above the control (never inside it), an optional hint and the field's validation message. --}}
<div {{ $attributes->class(['min-w-0']) }}>
    <label id="{{ $for }}-label" for="{{ $for }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}</label>
    {{ $slot }}
    @if ($hint)
        <p id="{{ $for }}-hint" class="mt-1.5 text-sm text-slate-500">{{ $hint }}</p>
    @endif
    @if ($error && isset($errors))
        @error($error)
            <p id="{{ $for }}-error" class="mt-1.5 flex items-center gap-1 text-sm font-medium text-red-700">
                <x-bladewind::icon name="exclamation-circle" class="size-4 shrink-0" />
                {{ $message }}
            </p>
        @enderror
    @endif
</div>

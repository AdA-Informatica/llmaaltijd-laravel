@props([
    'id',
    'name' => null,
    'value' => '',
    'placeholder' => __('ui.common.select_date'),
    'invalid' => false,
])

{{--
    A yyyy-mm-dd date: the native date input below the lg breakpoint (the platform picker on phones and tablets),
    the BladewindUI datepicker from lg up. Bind it with wire:model, or give it a name to submit it with a form.
--}}
<div x-data="responsiveDate(@js((string) $value), @js($id.'-label'))" x-modelable="value" {{ $attributes->class(['min-w-0']) }}>
    @if ($name)
        <input type="hidden" name="{{ $name }}" x-bind:value="value" value="{{ $value }}">
    @endif

    <div wire:ignore>
        <input id="{{ $id }}" type="date" x-model="value" value="{{ $value }}" @if ($invalid) aria-invalid="true" @endif class="app-control w-full lg:hidden">

        {{-- BladewindUI keeps the machine value (yyyy-mm-dd); a Dutch date is shown over it. --}}
        <div x-ref="desktop" x-on:change="pickDesktopDate($event)" class="relative hidden lg:block [&_.bw-input-wrapper]:mb-0 [&_input.bw-input]:cursor-pointer [&_input.bw-input]:text-transparent [&_input.bw-input]:caret-transparent">
            <x-bladewind::datepicker :name="$id.'_desktop'" :selected_value="(string) $value" :placeholder="$placeholder" label="" format="yyyy-mm-dd" week_starts="monday" />
            <span x-text="readableValue()" class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-base text-slate-900" aria-hidden="true"></span>
        </div>
    </div>
</div>

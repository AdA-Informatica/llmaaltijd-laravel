@props([
    'id',
    'name' => null,
    'options' => [],
    'selected' => '',
    'placeholder',
])

{{--
    One choice from $options (value => label): a native select below the lg breakpoint (the platform picker on phones
    and tablets), the BladewindUI select from lg up. Labels are escaped here because BladewindUI prints item labels as HTML.
--}}
<div x-data="responsiveSelect(@js((string) $selected), @js($id.'-label'))" x-modelable="value" {{ $attributes->class(['min-w-0']) }}>
    @if ($name)
        <input type="hidden" name="{{ $name }}" x-bind:value="value" value="{{ $selected }}">
    @endif

    <div wire:ignore>
        <select id="{{ $id }}" x-model="value" class="bw-raw-select w-full lg:hidden">
            <option value="">{{ $placeholder }}</option>
            @foreach ($options as $value => $label)
                <option value="{{ $value }}" @selected((string) $value === (string) $selected)>{{ $label }}</option>
            @endforeach
        </select>

        <div x-ref="desktop" x-on:click="pullFromDesktop()" x-on:keyup="pullFromDesktop()" class="hidden lg:block [&_.bw-select]:mb-0 [&_.reset]:hidden!">
            <x-bladewind::select :name="$id.'_desktop'" data="manual" :selected_value="(string) $selected" :placeholder="$placeholder" :add_clearing="false">
                @foreach (['' => $placeholder] + $options as $value => $label)
                    <div class="bw-select-item flex cursor-pointer items-center gap-2 py-2.5 pr-3 pl-4 text-base text-slate-900 hover:bg-primary-50" role="option" aria-selected="false" data-label="{{ $label }}" data-value="{{ $value }}">
                        <span class="grow text-left">{{ $label }}</span>
                        <x-bladewind::icon name="check" class="hidden size-5 shrink-0 text-primary-600 svg-{{ $value }}" />
                    </div>
                @endforeach
            </x-bladewind::select>
        </div>
    </div>
</div>

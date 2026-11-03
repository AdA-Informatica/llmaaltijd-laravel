@props([
    'variant' => 'primary',
    'href' => null,
    'icon' => null,
    'submit' => false,
    'block' => false,
])

{{-- One button for the whole app: BladewindUI's button with fixed sizing and three variants (primary, secondary, danger). --}}
<x-bladewind::button
    :tag="$href ? 'a' : 'button'"
    :href="$href"
    :type="$variant === 'secondary' ? 'secondary' : 'primary'"
    :color="$variant === 'danger' ? 'red' : ''"
    :outline="$variant === 'secondary'"
    :can_submit="$submit"
    :icon="$icon"
    radius="medium"
    :uppercasing="false"
    {{ $attributes->class([
        'inline-flex! min-h-12 min-w-0 items-center justify-center gap-2 whitespace-nowrap px-4! text-base! font-semibold tracking-normal! sm:px-5! [&>span]:grow-0 [&>svg]:m-0! [&>svg]:size-5! [&>svg]:shrink-0',
        'border-slate-300! text-slate-700! [&_svg]:text-slate-600!' => $variant === 'secondary',
        'w-full' => $block,
    ]) }}
>{{ $slot }}</x-bladewind::button>

@props(['meal'])

{{-- Bladewind renders data-label as HTML, so preserve escaping after attribute decoding. --}}
<div class="group flex cursor-pointer items-center py-2 pl-4 pr-3 text-base hover:bg-primary-600 hover:text-primary-50 bw-select-item"
     role="option" aria-selected="false" data-label="{{ e($meal->name) }}" data-value="{{ $meal->getKey() }}">
    <span class="grow text-left">{{ $meal->name }}</span>
    <x-bladewind::icon name="check-circle" class="hidden size-5 shrink-0 text-slate-400 svg-{{ $meal->getKey() }}" />
</div>

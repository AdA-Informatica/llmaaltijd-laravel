@props(['total'])

@php
    $band = match (true) {
        $total === null => null,
        $total >= config('prep_score.bands.good') => 'good',
        $total >= config('prep_score.bands.moderate') => 'moderate',
        default => 'poor',
    };
@endphp

<span {{ $attributes->class([
    'inline-flex shrink-0 flex-col items-center rounded-xl px-3 py-2 text-center',
    'bg-emerald-100 text-emerald-800' => $band === 'good',
    'bg-amber-100 text-amber-800' => $band === 'moderate',
    'bg-red-100 text-red-800' => $band === 'poor',
    'bg-slate-100 text-slate-500' => $band === null,
]) }}>
    @if ($total === null)
        <span class="text-xs font-semibold">{{ __('ui.prep_score.no_score') }}</span>
    @else
        <span class="text-2xl font-bold leading-none">{{ $total }}</span>
        <span class="mt-1 text-xs font-semibold">{{ __("ui.prep_score.bands.{$band}") }}</span>
    @endif
</span>

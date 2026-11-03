@props(['total'])

@php
    $band = match (true) {
        $total === null => null,
        $total >= config('prep_score.bands.good') => 'good',
        $total >= config('prep_score.bands.moderate') => 'moderate',
        default => 'poor',
    };
@endphp

{{-- Score and band are both written out, so the colour is never the only signal. --}}
<span {{ $attributes->class([
    'inline-flex size-14 shrink-0 flex-col items-center justify-center rounded-xl text-center',
    'bg-primary-100 text-primary-800' => $band === 'good',
    'bg-amber-100 text-amber-900' => $band === 'moderate',
    'bg-red-100 text-red-800' => $band === 'poor',
    'bg-slate-100 text-slate-600' => $band === null,
]) }}>
    @if ($total === null)
        <span class="px-1 text-[11px] leading-tight font-semibold">{{ __('ui.prep_score.no_score') }}</span>
    @else
        <span class="text-xl leading-none font-bold tabular-nums">{{ $total }}</span>
        <span class="mt-0.5 text-[11px] leading-none font-semibold">{{ __("ui.prep_score.bands.{$band}") }}</span>
    @endif
</span>

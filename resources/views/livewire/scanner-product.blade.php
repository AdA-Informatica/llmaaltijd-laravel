<div
    class="mx-auto w-full max-w-3xl px-6 py-6"
    x-data="{ loading: false }"
    x-on:barcode-scanned.window="loading = true; $wire.lookupProduct($event.detail.barcode).finally(() => loading = false)"
>
    <p x-show="loading" x-cloak class="text-sm font-medium text-slate-500" role="status">
        {{ __('ui.scanner.loading') }}
    </p>

    <div x-show="! loading">
        @if ($product !== null)
            <div class="mb-5">
                <p class="text-sm font-medium text-slate-500">{{ __('ui.scanner.scanned_product') }}</p>
                <h1 class="mt-1 text-3xl font-bold tracking-tight">{{ $product['name'] ?? __('ui.scanner.unnamed_product') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('ui.scanner.barcode', ['barcode' => $product['barcode']]) }}</p>
            </div>

            <x-bladewind::card :has_shadow="false">
                <h2 class="text-xl font-bold">{{ __('ui.scanner.nutrition_title') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('ui.scanner.per_100g') }}</p>

                @if (collect($product['nutrients'])->contains('estimated', true))
                    <p class="mt-3 text-sm text-orange-700">{{ __('ui.scanner.estimated_hint') }}</p>
                @endif

                <dl class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3">
                    @foreach ($product['nutrients'] as $nutrientName => $nutrient)
                        <div wire:key="nutrient-{{ $nutrientName }}">
                            <dt class="text-sm text-slate-500">{{ __("ui.scanner.nutrients.{$nutrientName}") }}</dt>
                            <dd @class(['mt-1 text-lg font-bold', 'text-slate-400' => $nutrient['value'] === null])>
                                @if ($nutrient['value'] === null)
                                    {{ __('ui.common.unknown') }}
                                @else
                                    {{ __('ui.scanner.amount', [
                                        'value' => str_replace('.', ',', (string) round($nutrient['value'], 2)),
                                        'unit' => __("ui.units.{$nutrient['unit']}"),
                                    ]) }}
                                @endif
                            </dd>
                            @if ($nutrient['estimated'])
                                <dd class="mt-1">
                                    <span class="inline-flex rounded-full bg-orange-100 px-2 py-0.5 text-xs font-semibold text-orange-700">
                                        {{ __('ui.scanner.estimated') }}
                                    </span>
                                </dd>
                            @endif
                        </div>
                    @endforeach
                </dl>
            </x-bladewind::card>

            <div class="mt-4">
                <x-nova-badge :nova="$product['nova']" />
            </div>
        @elseif ($error !== null)
            <x-bladewind::alert type="error" :show_close_icon="false">{{ $error }}</x-bladewind::alert>
        @else
            @error('form.barcode')
                <x-bladewind::alert type="error" :show_close_icon="false">{{ $message }}</x-bladewind::alert>
            @else
                <p class="text-sm text-slate-500">{{ __('ui.scanner.empty') }}</p>
            @enderror
        @endif

        @if ($product !== null || $error !== null || $errors->has('form.barcode'))
            <div class="mt-6">
                <x-bladewind::button
                    class="w-full"
                    type="secondary"
                    icon="qr-code"
                    radius="medium"
                    uppercasing="false"
                    x-on:click="$wire.resetProduct(); $dispatch('scanner-restart')"
                >
                    {{ __('ui.scanner.scan_again') }}
                </x-bladewind::button>
            </div>
        @endif
    </div>
</div>

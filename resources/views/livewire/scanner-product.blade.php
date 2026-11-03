<div
    class="mx-auto flex min-h-full w-full max-w-2xl flex-col px-4 pt-2 pb-12"
    x-data="{ loading: false }"
    x-on:barcode-scanned.window="loading = true; $wire.lookupProduct($event.detail.barcode).finally(() => loading = false)"
>
    <div x-show="loading" x-cloak class="flex flex-col gap-3" role="status" aria-label="{{ __('ui.scanner.loading') }}">
        <div class="h-12 animate-pulse rounded-xl bg-slate-200/70"></div>
        <div class="mt-1 h-8 w-2/3 animate-pulse rounded-lg bg-slate-200/70"></div>
        <div class="h-4 w-1/3 animate-pulse rounded bg-slate-200/70"></div>
        <div class="mt-2 h-40 animate-pulse rounded-2xl bg-slate-200/70"></div>
    </div>

    <div x-show="! loading" class="flex flex-1 flex-col gap-4">
        @if ($product !== null || $error !== null || $errors->has('form.barcode'))
            <x-button
                block
                variant="secondary"
                icon="qr-code"
                x-on:click="$wire.resetProduct(); $dispatch('scanner-restart')"
            >
                {{ __('ui.scanner.scan_again') }}
            </x-button>
        @endif

        @if ($product !== null)
            <div>
                <p class="text-sm font-medium text-primary-700">{{ __('ui.scanner.scanned_product') }}</p>
                <h1 class="mt-0.5 text-2xl font-bold tracking-tight text-slate-900 wrap-anywhere">{{ $product['name'] ?? __('ui.scanner.unnamed_product') }}</h1>
                <p class="text-sm text-slate-600">{{ __('ui.scanner.barcode', ['barcode' => $product['barcode']]) }}</p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                @if ($saved)
                    <x-button variant="secondary" icon="check-circle" disabled>{{ __('ui.products.saved') }}</x-button>
                @else
                    <x-button icon="plus" wire:click="saveToCatalog" wire:loading.attr="disabled" wire:target="saveToCatalog">{{ __('ui.products.save') }}</x-button>
                @endif
                <x-button variant="secondary" :href="route('products.show', ['product' => $product['barcode'], 'from' => 'scanner'])" icon="arrow-top-right-on-square">{{ __('ui.scanner.details') }}</x-button>
            </div>

            @php($proteinPer100g = $product['nutrients']['protein']['value'])
            <div class="grid grid-cols-2 gap-3" data-scanner-protein>
                <x-stat
                    :value="$proteinPer100g === null ? '–' : str_replace('.', ',', (string) round($proteinPer100g, 1)).' g'"
                    :label="__('ui.scanner.protein_per_100g')"
                />
                <x-stat
                    :value="$proteinPer100g === null || $product['serving']['grams'] === null ? '–' : str_replace('.', ',', (string) round($proteinPer100g * $product['serving']['grams'] / 100, 1)).' g'"
                    :label="$product['serving']['grams'] === null ? __('ui.scanner.serving_unknown') : __('ui.scanner.protein_per_serving', ['grams' => str_replace('.', ',', (string) round($product['serving']['grams'], 1))])"
                />
            </div>

            <livewire:product-alternatives :barcode="$product['barcode']" :limit="1" :key="'alternatives-'.$product['barcode']" lazy />

            <x-nutrition-card :nutrients="$product['nutrients']" />
            <x-nova-badge :nova="$product['nova']" />
        @elseif ($error !== null)
            <x-bladewind::alert type="error" :show_close_icon="false">{{ $error }}</x-bladewind::alert>
        @else
            @error('form.barcode')
                <x-bladewind::alert type="error" :show_close_icon="false">{{ $message }}</x-bladewind::alert>
            @else
                <div class="flex flex-1 flex-col items-center justify-center gap-3 py-8 text-center text-slate-500" data-scanner-empty>
                    <x-bladewind::icon name="shopping-bag" class="size-24 stroke-1" />
                    <p>{{ __('ui.scanner.empty') }}</p>
                </div>
            @enderror
        @endif
    </div>
</div>

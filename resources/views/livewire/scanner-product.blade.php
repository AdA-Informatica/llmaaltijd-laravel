<div
    class="mx-auto w-full max-w-2xl px-4 pt-2 pb-6"
    x-data="{ loading: false }"
    x-on:barcode-scanned.window="loading = true; $wire.lookupProduct($event.detail.barcode).finally(() => loading = false)"
>
    <div x-show="loading" x-cloak class="flex flex-col gap-3" role="status" aria-label="{{ __('ui.scanner.loading') }}">
        <div class="h-8 w-2/3 animate-pulse rounded-lg bg-slate-200/70"></div>
        <div class="h-4 w-1/3 animate-pulse rounded bg-slate-200/70"></div>
        <div class="mt-2 h-40 animate-pulse rounded-2xl bg-slate-200/70"></div>
    </div>

    <div x-show="! loading" class="flex flex-col gap-4">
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
                <x-button variant="secondary" :href="route('products.show', $product['barcode'])" icon="arrow-top-right-on-square">{{ __('ui.scanner.details') }}</x-button>
            </div>

            <x-nutrition-card :nutrients="$product['nutrients']" />
            <x-nova-badge :nova="$product['nova']" />
        @elseif ($error !== null)
            <x-bladewind::alert type="error" :show_close_icon="false">{{ $error }}</x-bladewind::alert>
        @else
            @error('form.barcode')
                <x-bladewind::alert type="error" :show_close_icon="false">{{ $message }}</x-bladewind::alert>
            @else
                <div class="flex flex-col items-center gap-2 py-6 text-center">
                    <span class="flex size-12 items-center justify-center rounded-2xl bg-primary-50 text-primary-600">
                        <x-bladewind::icon name="qr-code" class="size-6" />
                    </span>
                    <p class="max-w-xs text-slate-600">{{ __('ui.scanner.empty') }}</p>
                </div>
            @enderror
        @endif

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
    </div>
</div>

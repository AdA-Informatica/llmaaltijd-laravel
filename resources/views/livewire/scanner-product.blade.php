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

            <x-nutrition-card :nutrients="$product['nutrients']" />
            <div class="mt-5">
                @if ($saved)
                    <p class="text-sm font-medium text-emerald-700" role="status">{{ __('ui.products.saved_to_catalog') }}</p>
                @else
                    <x-bladewind::button type="secondary" radius="medium" uppercasing="false" wire:click="saveToCatalog">
                        {{ __('ui.products.save_to_catalog') }}
                    </x-bladewind::button>
                @endif
            </div>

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

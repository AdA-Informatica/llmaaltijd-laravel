<div>
    @if ($product !== null)
        <div class="mb-6">
            <h1 class="text-3xl font-bold tracking-tight">{{ $product['name'] ?? __('ui.scanner.unnamed_product') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('ui.scanner.barcode', ['barcode' => $product['barcode']]) }}</p>
        </div>

        <div class="my-5">
            @if ($saved)
                <p class="text-sm font-medium text-emerald-700" role="status">{{ __('ui.products.saved_to_catalog') }}</p>
            @else
                <x-bladewind::button type="secondary" radius="medium" uppercasing="false" wire:click="saveToCatalog">
                    {{ __('ui.products.save_to_catalog') }}
                </x-bladewind::button>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <x-prep-score :prep-score="$product['prep_score']" />
            <div class="flex flex-col gap-5">
                <x-nutrition-card :nutrients="$product['nutrients']" />
                <x-nova-badge :nova="$product['nova']" />
            </div>
        </div>
    @else
        <x-bladewind::alert type="error" :show_close_icon="false">{{ $error }}</x-bladewind::alert>
    @endif
</div>
